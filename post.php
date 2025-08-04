<?php
// File: post.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = DB::getInstance();

// Grab and sanitize URL parameters
$categorySlug = isset($_GET['category']) ? trim($_GET['category']) : '';
$postSlug     = isset($_GET['slug'])     ? trim($_GET['slug'])     : '';

// Fetch the post
$sql = "
    SELECT
      p.title,
      p.content,
      p.created_at,
      c.name       AS category_name,
      u.username   AS author_name
    FROM posts p
    JOIN categories c ON p.category_id = c.id
    JOIN users u      ON p.user_id     = u.id
    WHERE c.slug = :category
      AND p.slug = :slug
      AND p.status = 'published'
    LIMIT 1
";

$post = $db->selectOne($sql, [
    ':category' => $categorySlug,
    ':slug'     => $postSlug,
]);

// 404 if not found
if (!$post) {
    header("HTTP/1.1 404 Not Found");
    include(__DIR__ . "/includes/inc-header.php");
    ?>
    <main class="bg-gray-50 min-h-[calc(100vh-4rem)] flex items-center justify-center px-4">
      <div class="text-center">
        <h1 class="text-6xl font-extrabold text-gray-800 mb-4">404</h1>
        <p class="text-lg text-gray-600 mb-6">Sorry, we couldn’t find that article.</p>
        <a href="<?= fullUrl() ?>"
           class="inline-flex items-center bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg shadow transition">
          <i class="fas fa-arrow-left mr-2"></i>Back to Home
        </a>
      </div>
    </main>
    <?php
    include(__DIR__ . "/includes/inc-footer.php");
    exit;
}

include(__DIR__ . "/includes/inc-header.php");
?>
<!-- Tailwind Typography for rich HTML styling -->
<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@tailwindcss/typography@0.5.9/dist/typography.min.css"/>

<main class="bg-gray-50 py-16 px-4">
  <div class="max-w-3xl mx-auto space-y-12">

    <!-- Breadcrumbs -->
    <nav class="flex text-sm text-gray-500 space-x-2" aria-label="Breadcrumb">
      <a href="<?= htmlspecialchars(fullUrl()) ?>" class="hover:text-gray-700 flex items-center">
        <i class="fas fa-home mr-1"></i>Home
      </a>
      <span>/</span>
      <a href="<?= htmlspecialchars(fullUrl() . $categorySlug . '/') ?>"
         class="hover:text-gray-700">
        <?= htmlspecialchars($post['category_name'], ENT_QUOTES) ?>
      </a>
      <span>/</span>
      <span class="text-gray-700"><?= htmlspecialchars($post['title'], ENT_QUOTES) ?></span>
    </nav>

    <!-- Article Card -->
    <article class="bg-white rounded-2xl shadow-lg overflow-hidden">
      <header class="px-8 py-6 border-b">
        <h1 class="text-5xl font-extrabold text-gray-900 mb-4">
          <?= htmlspecialchars($post['title'], ENT_QUOTES) ?>
        </h1>
        <div class="flex flex-wrap text-sm text-gray-500 space-x-4">
          <time datetime="<?= date('Y-m-d', strtotime($post['created_at'])) ?>">
            <?= date('F j, Y', strtotime($post['created_at'])) ?>
          </time>
          <span>in 
            <a href="<?= htmlspecialchars(fullUrl() . $categorySlug . '/') ?>"
               class="text-indigo-600 hover:underline">
              <?= htmlspecialchars($post['category_name'], ENT_QUOTES) ?>
            </a>
          </span>
          <span>by <?= htmlspecialchars($post['author_name'], ENT_QUOTES) ?></span>
        </div>
      </header>

      <section class="prose prose-lg prose-indigo mx-auto px-8 py-6">
        <?= $post['content'] ?>
      </section>

      <footer class="px-8 py-6 border-t flex justify-between items-center text-gray-500">
        <a href="<?= htmlspecialchars(fullUrl() . $categorySlug . '/') ?>"
           class="inline-flex items-center hover:text-indigo-600">
          <i class="fas fa-arrow-left mr-1"></i>Back to <?= htmlspecialchars($post['category_name'], ENT_QUOTES) ?>
        </a>
        <a href="<?= htmlspecialchars(fullUrl()) ?>"
           class="inline-flex items-center hover:text-indigo-600">
          Home<i class="fas fa-arrow-right ml-1"></i>
        </a>
      </footer>
    </article>

  </div>
</main>

<?php include(__DIR__ . "/includes/inc-footer.php"); ?>