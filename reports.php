<?php
// File: reports.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect non-admin users
if (!isAdmin()) {
    header("Location: " . fullUrl() . "login/");
    exit();
}

$db = DB::getInstance();

// Summary data
$totalPosts      = (int)$db->selectOne("SELECT COUNT(*) AS cnt FROM posts")['cnt'];
$publishedPosts  = (int)$db->selectOne("SELECT COUNT(*) AS cnt FROM posts WHERE status = 'published'")['cnt'];
$draftPosts      = (int)$db->selectOne("SELECT COUNT(*) AS cnt FROM posts WHERE status = 'draft'")['cnt'];
$archivedPosts   = (int)$db->selectOne("SELECT COUNT(*) AS cnt FROM posts WHERE status = 'archived'")['cnt'];
$categoryCount   = (int)$db->selectOne("SELECT COUNT(*) AS cnt FROM categories")['cnt'];

// Posts by category
$postsByCategory = $db->select("
    SELECT c.name AS category, COUNT(p.id) AS post_count
    FROM categories c
    LEFT JOIN posts p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY post_count DESC
");

// Recent published posts
$recentPosts = $db->select("
    SELECT title, slug, created_at
    FROM posts
    WHERE status = 'published'
    ORDER BY created_at DESC
    LIMIT 5
");

include(__DIR__ . "/includes/inc-header.php");
?>

<main class="bg-gray-100 min-h-screen py-12 px-4">
  <div class="max-w-6xl mx-auto">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-3xl font-semibold text-gray-800 flex items-center">
        <i class="fas fa-chart-line text-indigo-600 mr-2"></i>
        Blog Reports
      </h1>
    </div>
    <hr class="border-t-2 border-gray-200 mb-8">

    <!-- Summary Cards -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
      <!-- Total Posts -->
      <div class="bg-white rounded-xl shadow p-6">
        <h2 class="text-lg font-medium text-gray-700">Total Posts</h2>
        <p class="mt-2 text-3xl font-bold text-indigo-600"><?= $totalPosts ?></p>
      </div>
      <!-- Published -->
      <div class="bg-white rounded-xl shadow p-6">
        <h2 class="text-lg font-medium text-gray-700">Published</h2>
        <p class="mt-2 text-3xl font-bold text-green-600"><?= $publishedPosts ?></p>
      </div>
      <!-- Draft -->
      <div class="bg-white rounded-xl shadow p-6">
        <h2 class="text-lg font-medium text-gray-700">Drafts</h2>
        <p class="mt-2 text-3xl font-bold text-yellow-600"><?= $draftPosts ?></p>
      </div>
      <!-- Categories -->
      <div class="bg-white rounded-xl shadow p-6">
        <h2 class="text-lg font-medium text-gray-700">Categories</h2>
        <p class="mt-2 text-3xl font-bold text-indigo-600"><?= $categoryCount ?></p>
      </div>
    </section>

    <!-- Detailed Reports -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Posts by Category -->
      <div class="bg-white rounded-xl shadow overflow-x-auto">
        <div class="p-6">
          <h3 class="text-2xl font-semibold text-gray-800 mb-4">Posts by Category</h3>
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left text-sm font-medium text-gray-500 uppercase">Category</th>
                <th class="px-4 py-2 text-right text-sm font-medium text-gray-500 uppercase">Posts</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <?php foreach ($postsByCategory as $row): ?>
              <tr>
                <td class="px-4 py-2 text-sm text-gray-700"><?= htmlspecialchars($row['category'], ENT_QUOTES) ?></td>
                <td class="px-4 py-2 text-sm text-gray-700 text-right"><?= $row['post_count'] ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Posts -->
      <div class="bg-white rounded-xl shadow overflow-x-auto">
        <div class="p-6">
          <h3 class="text-2xl font-semibold text-gray-800 mb-4">Recent Published Posts</h3>
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left text-sm font-medium text-gray-500 uppercase">Title</th>
                <th class="px-4 py-2 text-left text-sm font-medium text-gray-500 uppercase">Date</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <?php foreach ($recentPosts as $post): ?>
              <tr>
                <td class="px-4 py-2 text-sm text-indigo-600">
                  <a href="<?= fullUrl() . '/' . htmlspecialchars($post['slug'], ENT_QUOTES) . '/' ?>" class="hover:underline">
                    <?= htmlspecialchars($post['title'], ENT_QUOTES) ?>
                  </a>
                </td>
                <td class="px-4 py-2 text-sm text-gray-700">
                  <?= date('M j, Y', strtotime($post['created_at'])) ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

  </div>
</main>

<?php include(__DIR__ . "/includes/inc-footer.php"); ?>