<?php
// File: category.php

require_once(__DIR__ . '/includes/inc-db-connection.php');
require_once(__DIR__ . '/includes/inc-functions.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db           = DB::getInstance();
$categorySlug = trim($_GET['category'] ?? '');

// Load the category
$cat = $db->selectOne(
  "SELECT id, name, description 
     FROM categories 
    WHERE slug = :slug 
    LIMIT 1",
  [':slug' => $categorySlug]
);

if (!$cat) {
    header("HTTP/1.1 404 Not Found");
    include(__DIR__ . '/includes/inc-header.php');
    echo '<main class="p-8 text-center"><h1 class="text-4xl">404</h1><p>Category not found.</p></main>';
    include(__DIR__ . '/includes/inc-footer.php');
    exit;
}

// Fetch published posts in this category
$posts = $db->select(
  "SELECT p.title, p.slug, p.created_at, u.username AS author
     FROM posts p
     JOIN users u ON p.user_id = u.id
    WHERE p.category_id = :cat_id
      AND p.status = 'published'
    ORDER BY p.created_at DESC",
  [':cat_id' => $cat['id']]
);

include(__DIR__ . '/includes/inc-header.php');
?>
<main class="bg-gray-50 py-16 px-4">
  <div class="max-w-4xl mx-auto space-y-8">
    <header class="text-center">
      <h1 class="text-4xl font-extrabold text-gray-800"><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></h1>
      <?php if (!empty($cat['description'])): ?>
        <p class="mt-2 text-gray-600"><?= htmlspecialchars($cat['description'], ENT_QUOTES) ?></p>
      <?php endif; ?>
    </header>

    <?php if (empty($posts)): ?>
      <p class="text-center text-gray-500">No posts in this category yet.</p>
    <?php else: ?>
      <div class="space-y-6">
        <?php foreach ($posts as $p): ?>
          <article class="bg-white p-6 rounded-lg shadow hover:shadow-md transition">
            <h2 class="text-2xl font-semibold text-indigo-600">
              <a href="<?= fullUrl() . urlencode($categorySlug) . '/' . htmlspecialchars($p['slug'],ENT_QUOTES) ?>/">
                <?= htmlspecialchars($p['title'], ENT_QUOTES) ?>
              </a>
            </h2>
            <div class="text-sm text-gray-500 mt-1">
              <time datetime="<?= date('Y-m-d', strtotime($p['created_at'])) ?>">
                <?= date('F j, Y', strtotime($p['created_at'])) ?>
              </time>
              <span>by <?= htmlspecialchars($p['author'], ENT_QUOTES) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php include(__DIR__ . '/includes/inc-footer.php'); ?>