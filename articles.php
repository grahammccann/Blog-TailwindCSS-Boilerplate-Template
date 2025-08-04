<?php
// File: articles.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isAdmin()) {
    header("Location: " . fullUrl() . "login/");
    exit();
}

$db           = DB::getInstance();
$currentUser  = getCurrentUser();
$siteSettings = getSiteSettings();
$error        = '';
$success      = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            $db->delete('posts', 'id', $id);
            header("Location: " . fullUrl() . "articles.php?deleted=1");
            exit();
        } catch (Exception $ex) {
            $error = 'Error deleting post: ' . $ex->getMessage();
        }
    }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action']        ?? '';
    $id          = (int)($_POST['id']      ?? 0);
    $title       = trim($_POST['title']    ?? '');
    $slug        = trim($_POST['slug']     ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $content     = trim($_POST['content']  ?? '');
    $status      = $_POST['status']        ?? 'draft';

    if (
        $action !== 'update' ||
        $id < 1 || $title === '' || $slug === '' || $category_id < 1 ||
        $content === '' || !in_array($status, ['draft', 'published', 'archived'], true)
    ) {
        $error = 'All fields are required, and status must be valid.';
    } else {
        try {
            $db->update('posts', 'id', $id, [
                'title'       => $title,
                'slug'        => $slug,
                'category_id' => $category_id,
                'content'     => $content,
                'status'      => $status,
            ]);
            header("Location: " . fullUrl() . "articles.php?saved=1");
            exit();
        } catch (Exception $ex) {
            $error = 'Error updating post: ' . $ex->getMessage();
        }
    }
}

// Alerts
if (isset($_GET['deleted'])) {
    $success = 'Post deleted successfully.';
} elseif (isset($_GET['saved'])) {
    $success = 'Changes saved successfully.';
}

// Edit Mode
$editMode = false;
$editPost = [
    'id' => null, 'title' => '', 'slug' => '',
    'category_id' => null, 'content' => '', 'status' => 'draft'
];
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    if ($row = $db->selectOneByField('posts', 'id', $eid)) {
        $editMode = true;
        $editPost = $row;
    } else {
        $error = 'Post not found.';
    }
}

// Fetch data
$posts      = $db->select(
    "SELECT p.id, p.title, p.slug, c.name AS category, c.slug AS category_slug, 
            u.username AS author, p.created_at, p.status
     FROM posts p
     LEFT JOIN categories c ON p.category_id = c.id
     LEFT JOIN users u ON p.user_id = u.id
     ORDER BY p.id DESC"
);
$categories = $db->selectAll('categories');

include(__DIR__ . "/includes/inc-header.php");
?>

<main class="bg-gray-100 min-h-screen py-12 px-4">
  <div class="max-w-6xl mx-auto space-y-8">

    <h1 class="text-3xl font-bold text-gray-800 flex items-center">
      <i class="fas fa-newspaper text-indigo-600 mr-2"></i> Manage Posts
    </h1>

    <?php renderAlerts($success, $error); ?>

    <?php if ($editMode): ?>
      <div class="bg-white p-6 rounded-lg shadow">
        <h2 class="text-2xl font-semibold text-gray-700 mb-4 flex items-center">
          <i class="fas fa-pencil-alt text-yellow-500 mr-2"></i> Edit Post
        </h2>

        <form method="POST" class="space-y-4">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editPost['id'] ?>">

          <div class="grid md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700">Title</label>
              <input type="text" name="title" value="<?= e($editPost['title']) ?>" required
                     class="mt-1 w-full px-4 py-2 border rounded-lg text-sm focus:ring-indigo-400">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Slug</label>
              <input type="text" name="slug" value="<?= e($editPost['slug']) ?>" required
                     class="mt-1 w-full px-4 py-2 border rounded-lg text-sm focus:ring-indigo-400">
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Category</label>
            <select name="category_id" required
                    class="mt-1 w-full px-4 py-2 border rounded-lg text-sm focus:ring-indigo-400">
              <option value="">— Select —</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['id']) ?>"
                  <?= $cat['id'] == $editPost['category_id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Status</label>
            <select name="status" required
                    class="mt-1 w-full px-4 py-2 border rounded-lg text-sm focus:ring-indigo-400">
              <option value="draft"     <?= $editPost['status'] === 'draft'     ? 'selected' : '' ?>>Draft</option>
              <option value="published" <?= $editPost['status'] === 'published' ? 'selected' : '' ?>>Published</option>
              <option value="archived"  <?= $editPost['status'] === 'archived'  ? 'selected' : '' ?>>Archived</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Content</label>
            <textarea name="content" rows="10" required
                      class="mt-1 w-full px-4 py-2 border rounded-lg text-sm focus:ring-indigo-400"><?= e($editPost['content']) ?></textarea>
          </div>

          <div class="text-right">
            <a href="<?= e(fullUrl() . 'articles.php') ?>"
               class="inline-flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition mr-4 text-sm">
              <i class="fas fa-times"></i>
            </a>
            <button type="submit"
                    class="inline-flex items-center bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg text-sm">
              <i class="fas fa-save"></i>
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <!-- Mobile Cards -->
    <div class="md:hidden space-y-4">
      <?php foreach ($posts as $post): ?>
        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex justify-between items-start">
            <div>
              <div class="text-sm text-gray-500">#<?= (int)$post['id'] ?> – <?= e($post['status']) ?></div>
              <h3 class="text-lg font-semibold text-gray-800">
                <a href="<?= e(fullUrl() . $post['category_slug'] . '/' . $post['slug'] . '/') ?>"
                   class="hover:underline" target="_blank">
                  <?= e($post['title']) ?>
                </a>
              </h3>
              <div class="mt-1 text-sm text-gray-600">
                <?= e($post['category']) ?> • by <?= e($post['author']) ?>
              </div>
              <div class="text-xs text-gray-500"><?= e($post['created_at']) ?></div>
            </div>
            <div class="flex items-center gap-2 mt-2">
              <a href="<?= e(fullUrl() . 'articles.php?edit=' . (int)$post['id']) ?>"
                 class="p-2 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200">
                <i class="fas fa-edit"></i>
              </a>
              <a href="<?= e(fullUrl() . 'articles.php?delete=' . (int)$post['id']) ?>"
                 onclick="return confirm('Delete this post?');"
                 class="p-2 bg-red-100 text-red-700 rounded hover:bg-red-200">
                <i class="fas fa-trash-alt"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Desktop Table -->
    <div class="hidden md:block bg-white rounded-lg shadow overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php foreach ($posts as $post): ?>
            <tr>
              <td class="px-6 py-4 text-sm"><?= (int)$post['id'] ?></td>
              <td class="px-6 py-4 text-sm">
                <a href="<?= e(fullUrl() . $post['category_slug'] . '/' . $post['slug'] . '/') ?>"
                   class="text-indigo-600 hover:underline" target="_blank">
                  <?= e($post['title']) ?>
                </a>
              </td>
              <td class="px-6 py-4 text-sm"><?= e($post['category']) ?></td>
              <td class="px-6 py-4 text-sm"><?= e($post['status']) ?></td>
              <td class="px-6 py-4 text-sm"><?= e($post['author']) ?></td>
              <td class="px-6 py-4 text-sm"><?= e($post['created_at']) ?></td>
              <td class="px-6 py-4 text-sm text-right">
                <div class="inline-flex items-center gap-2 justify-end">
                  <a href="<?= e(fullUrl() . 'articles.php?edit=' . (int)$post['id']) ?>"
                     class="p-2 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="<?= e(fullUrl() . 'articles.php?delete=' . (int)$post['id']) ?>"
                     onclick="return confirm('Delete this post?');"
                     class="p-2 bg-red-100 text-red-700 rounded hover:bg-red-200">
                    <i class="fas fa-trash-alt"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</main>

<?php if (!empty($siteSettings['tinymce_api_key'])): ?>
  <script src="https://cdn.tiny.cloud/1/<?= e($siteSettings['tinymce_api_key']) ?>/tinymce/8/tinymce.min.js" referrerpolicy="origin"></script>
  <script>
    tinymce.init({
      selector: 'textarea[name="content"]',
      menubar: false,
      height: 500,
      plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
      toolbar: 'undo redo | formatselect | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code',
      automatic_uploads: true,
      images_upload_url: '<?= e(fullUrl()) ?>uploads.php',
      images_upload_handler: function (blobInfo, progress) {
        return new Promise(function (resolve, reject) {
          let xhr = new XMLHttpRequest();
          xhr.withCredentials = true;
          xhr.open('POST', '<?= e(fullUrl()) ?>uploads.php');
          xhr.upload.onprogress = e => progress(e.loaded / e.total * 100);
          xhr.onload = () => {
            if (xhr.status < 200 || xhr.status >= 300) return reject('HTTP Error: ' + xhr.status);
            let json;
            try { json = JSON.parse(xhr.responseText); } catch (e) { return reject('Invalid JSON: ' + xhr.responseText); }
            if (!json.location) return reject('Invalid JSON: ' + xhr.responseText);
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