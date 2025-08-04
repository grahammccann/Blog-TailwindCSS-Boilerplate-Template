<?php
// File: post-article.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn()) {
    header("Location: " . fullUrl() . "login/");
    exit();
}

$currentUser   = getCurrentUser();
$siteSettings  = getSiteSettings();
$db            = DB::getInstance();

$error         = '';
$success       = '';
$title         = $_POST['title']            ?? '';
$content       = $_POST['content']          ?? '';
$cat_id        = $_POST['category']         ?? '';
$slug          = $_POST['slug']             ?? '';
$focus_keyword = trim($_POST['focus_keyword'] ?? '');

// Load categories
try {
    $categories = $db->selectAll('categories');
} catch (Exception $e) {
    $categories = [];
    $error      = 'Could not load categories.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($title) || empty($content) || empty($cat_id) || empty($slug) || empty($focus_keyword)) {
        $error = 'All fields including the SEO Focus Keyword are required.';
    } elseif (str_word_count($focus_keyword) < 3) {
        $error = 'SEO Focus Keyword must be at least 3 words long.';
    } elseif (stripos($content, $focus_keyword) === false) {
        $error = 'Your article content must include the exact SEO Focus Keyword phrase.';
    } else {
        $slugToUse = $slug ?: createSlug($title);
        try {
            $newId = $db->insert('posts', [
                'user_id'       => $currentUser['id'],
                'title'         => $title,
                'slug'          => $slugToUse,
                'content'       => $content,
                'category_id'   => $cat_id,
                'focus_keyword' => $focus_keyword,
                'status'        => 'published',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            if ($newId) {
                $success = 'Article published successfully!';
                // clear form
                $title = $content = $cat_id = $slug = $focus_keyword = '';
            }
        } catch (Exception $ex) {
            $error = 'There was an error saving your article.';
        }
    }
}

include(__DIR__ . "/includes/inc-header.php");

// TinyMCE Cloud API key from settings
$tinyApiKey = trim($siteSettings['tinymce_api_key'] ?? '');
?>

<main class="bg-gray-100 min-h-[calc(100vh-4rem)] py-10 px-4">
  <div class="w-full bg-white shadow-lg overflow-hidden">
    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6">
      <h1 class="text-3xl font-bold text-white">Post New Article</h1>
      <p class="text-blue-200 mt-1">Share your latest insights</p>
    </div>

    <div class="p-8">
	
      <?php renderAlerts($success, $error); ?>

      <?php if (empty($tinyApiKey)): ?>
        <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg flex items-center">
          <i class="fas fa-exclamation-triangle mr-2"></i>
          TinyMCE API key is not set. Rich text editor will be unavailable.
        </div>
      <?php endif; ?>

      <form id="postArticleForm" action="" method="POST"
            class="space-y-6" novalidate <?php if ($tinyApiKey): ?>onsubmit="tinymce.triggerSave()"<?php endif; ?>>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Title -->
          <div>
            <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Title</label>
            <input type="text" id="title" name="title"
                   value="<?= e($title) ?>"
                   required
                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-400 focus:border-transparent">
          </div>

          <!-- Slug -->
          <div>
            <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
            <input type="text" id="slug" name="slug"
                   value="<?= e($slug) ?>"
                   required
                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-400 focus:border-transparent">
          </div>

          <!-- SEO Focus Keyword -->
          <div class="md:col-span-2">
            <label for="focus_keyword" class="block text-sm font-medium text-gray-700 mb-1">SEO Focus Keyword</label>
            <input type="text" id="focus_keyword" name="focus_keyword"
                   value="<?= e($focus_keyword) ?>"
                   placeholder="e.g. how to optimise your PHP site"
                   required
                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-400 focus:border-transparent">
            <p class="mt-1 text-xs text-gray-500">Must be at least 3 words and appear exactly in your content.</p>
          </div>

          <!-- Category -->
          <div class="md:col-span-2">
            <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
            <select id="category" name="category" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-400 focus:border-transparent">
              <option value="" disabled <?= $cat_id ? '' : 'selected' ?>>— Select a category —</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['id']) ?>" <?= $cat_id == $cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Content -->
        <div>
          <label for="content" class="block text-sm font-medium text-gray-700 mb-1">Content</label>
          <textarea id="content" name="content" rows="12"
                    required
                    class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-indigo-400 focus:border-transparent"><?= e($content) ?></textarea>
        </div>

        <!-- Actions -->
        <div class="flex justify-end space-x-4">
          <a href="<?= e(fullUrl() . 'dashboard') ?>"
             class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
            Cancel
          </a>
          <button type="submit"
                  class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition flex items-center">
            <i class="fas fa-paper-plane mr-2"></i> Publish
          </button>
        </div>
      </form>
    </div>
  </div>
</main>

<!-- JS: Slug auto-generation -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const titleInput = document.getElementById('title');
    const slugInput = document.getElementById('slug');

    let manuallyEdited = false;

    slugInput.addEventListener('input', () => {
      manuallyEdited = true;
    });

    titleInput.addEventListener('input', () => {
      if (!manuallyEdited || slugInput.value.trim() === '') {
        const slug = titleInput.value.toLowerCase()
          .replace(/[^\w\s-]/g, '')
          .trim()
          .replace(/\s+/g, '-');
        slugInput.value = slug;
      }
    });
  });
</script>

<?php if ($tinyApiKey): ?>
  <!-- TinyMCE -->
  <script src="https://cdn.tiny.cloud/1/<?= e($tinyApiKey) ?>/tinymce/8/tinymce.min.js"
          referrerpolicy="origin" crossorigin="anonymous"></script>
  <script>
    tinymce.init({
      selector: '#content',
      menubar: false,
      height: 500,
      plugins:
        'anchor autolink charmap codesample emoticons image link lists media ' +
        'searchreplace table visualblocks wordcount',
      toolbar:
        'undo redo | formatselect | bold italic underline strikethrough | ' +
        'alignleft aligncenter alignright alignjustify | ' +
        'bullist numlist outdent indent | link image media | code',
      automatic_uploads: true,
      images_upload_url: '<?= e(fullUrl()) ?>uploads.php',
      images_upload_handler: function (blobInfo, progress) {
        return new Promise(function (resolve, reject) {
          let xhr = new XMLHttpRequest();
          xhr.withCredentials = true;
          xhr.open('POST', '<?= e(fullUrl()) ?>uploads.php');
          xhr.upload.onprogress = e => progress(e.loaded / e.total * 100);
          xhr.onload = () => {
            if (xhr.status < 200 || xhr.status >= 300) {
              return reject('HTTP Error: ' + xhr.status);
            }
            let json;
            try { json = JSON.parse(xhr.responseText); }
            catch (e) { return reject('Invalid JSON: ' + xhr.responseText); }
            if (!json.location) {
              return reject('Invalid JSON: ' + xhr.responseText);
            }
            resolve(json.location);
          };
          xhr.onerror = () => reject('Image upload failed. Code: ' + xhr.status);
          let formData = new FormData();
          formData.append('file', blobInfo.blob(), blobInfo.filename());
          xhr.send(formData);
        });
      }
    });
  </script>
<?php endif; ?>

<?php include(__DIR__ . "/includes/inc-footer.php"); ?>