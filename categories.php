<?php
// File: categories.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isAdmin()) {
    header("Location: " . fullUrl() . "login/");
    exit();
}

$db      = DB::getInstance();
$error   = '';
$success = '';

include(__DIR__ . "/includes/inc-header.php");

// Handle Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action']      ?? '';
    $id          = (int)($_POST['id']    ?? 0);
    $name        = trim($_POST['name']   ?? '');
    $description = trim($_POST['description'] ?? '');
    $slug        = createSlug($name);

    if ($name === '') {
        $error = 'Please provide a category name.';
    } else {
        try {
            if ($action === 'create') {
                $db->insert('categories', [
                    'name'        => $name,
                    'slug'        => $slug,
                    'description' => $description,
                ]);
                $success = 'Category created successfully.';
            } elseif ($action === 'update' && $id > 0) {
                $db->update('categories', 'id', $id, [
                    'name'        => $name,
                    'slug'        => $slug,
                    'description' => $description,
                ]);
                $success = 'Category updated successfully.';
            }
        } catch (Exception $ex) {
            $error = ($action === 'create' ? 'Error creating category: ' : 'Error updating category: ') . $ex->getMessage();
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            $db->delete('categories', 'id', $id);
            header("Location: " . fullUrl() . "categories.php?deleted=1");
            exit();
        } catch (Exception $ex) {
            $error = 'Error deleting category: ' . $ex->getMessage();
        }
    }
}

if (isset($_GET['deleted'])) {
    $success = 'Category deleted successfully.';
}

// Edit Mode
$editMode     = false;
$editCategory = ['id' => null, 'name' => '', 'description' => ''];
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    if ($row = $db->selectOneByField('categories', 'id', $eid)) {
        $editMode     = true;
        $editCategory = $row;
    } else {
        $error = 'Category not found.';
    }
}

// Fetch All
$categories = $db->selectAll('categories');
?>

<main class="bg-gray-100 min-h-screen py-12 px-4">
  <div class="max-w-4xl mx-auto space-y-8">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between space-y-4 sm:space-y-0">
      <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 flex items-center">
        <i class="fas fa-tags text-indigo-600 mr-2"></i>
        Manage Categories
      </h1>
      <?php if (!$editMode): ?>
        <a href="#form"
           class="inline-flex items-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow transition">
          <i class="fas fa-plus"></i>
        </a>
      <?php endif; ?>
    </div>

    <?php renderAlerts($success, $error); ?>

    <!-- Form -->
    <div id="form" class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-xl sm:text-2xl font-semibold text-gray-700 mb-4 flex items-center">
        <?php if ($editMode): ?>
          <i class="fas fa-pencil-alt text-yellow-500 mr-2"></i> Edit Category
        <?php else: ?>
          <i class="fas fa-plus text-green-500 mr-2"></i> Add Category
        <?php endif; ?>
      </h2>

      <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="<?= $editMode ? 'update' : 'create' ?>">
        <?php if ($editMode): ?>
          <input type="hidden" name="id" value="<?= (int)$editCategory['id'] ?>">
        <?php endif; ?>

        <div>
          <label class="block text-sm font-medium text-gray-700">Name</label>
          <input type="text" name="name"
                 value="<?= htmlspecialchars($editCategory['name']) ?>"
                 required
                 class="mt-1 block w-full px-4 py-2 border rounded-lg focus:ring-indigo-400 focus:border-transparent text-sm">
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700">Description</label>
          <textarea name="description" rows="3"
                    class="mt-1 block w-full px-4 py-2 border rounded-lg focus:ring-indigo-400 focus:border-transparent text-sm"><?= htmlspecialchars($editCategory['description']) ?></textarea>
        </div>

        <div class="text-right">
          <?php if ($editMode): ?>
            <a href="<?= fullUrl() ?>categories.php"
               class="inline-flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg transition mr-4 text-sm">
              <i class="fas fa-times"></i>
            </a>
            <button type="submit"
                    class="inline-flex items-center bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg shadow transition text-sm">
              <i class="fas fa-save"></i>
            </button>
          <?php else: ?>
            <button type="submit"
                    class="inline-flex items-center bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg shadow transition text-sm">
              <i class="fas fa-plus"></i>
            </button>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Mobile Cards -->
    <div class="md:hidden space-y-4">
      <?php foreach ($categories as $cat): ?>
        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex justify-between items-start">
            <div>
              <div class="text-sm text-gray-500">ID: <?= (int)$cat['id'] ?></div>
              <h3 class="text-lg font-semibold text-gray-800">
                <a href="<?= fullUrl() . htmlspecialchars($cat['slug']) ?>/" class="hover:underline">
                  <?= htmlspecialchars($cat['name']) ?>
                </a>
              </h3>
              <?php if ($cat['description']): ?>
                <p class="text-sm text-gray-600"><?= htmlspecialchars($cat['description']) ?></p>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-2 text-right mt-1">
              <a href="<?= fullUrl() ?>categories.php?edit=<?= (int)$cat['id'] ?>"
                 class="inline-flex items-center p-2 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200 text-sm">
                <i class="fas fa-edit"></i>
              </a>
              <a href="<?= fullUrl() ?>categories.php?delete=<?= (int)$cat['id'] ?>"
                 onclick="return confirm('Delete this category?');"
                 class="inline-flex items-center p-2 bg-red-100 text-red-700 rounded hover:bg-red-200 text-sm">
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
            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500 uppercase">ID</th>
            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500 uppercase">Name</th>
            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500 uppercase">Description</th>
            <th class="px-6 py-3 text-right text-sm font-medium text-gray-500 uppercase sticky right-0 bg-gray-50 z-10">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td class="px-6 py-4"><?= (int)$cat['id'] ?></td>
              <td class="px-6 py-4">
                <a href="<?= fullUrl() . htmlspecialchars($cat['slug']) ?>/" class="text-indigo-600 hover:underline">
                  <?= htmlspecialchars($cat['name']) ?>
                </a>
              </td>
              <td class="px-6 py-4"><?= htmlspecialchars($cat['description']) ?></td>
              <td class="px-6 py-4 text-right sticky right-0 bg-white">
                <div class="flex justify-end gap-2">
                  <a href="<?= fullUrl() ?>categories.php?edit=<?= (int)$cat['id'] ?>"
                     class="inline-flex items-center p-2 bg-yellow-100 text-yellow-700 rounded hover:bg-yellow-200 text-sm">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="<?= fullUrl() ?>categories.php?delete=<?= (int)$cat['id'] ?>"
                     onclick="return confirm('Delete this category?');"
                     class="inline-flex items-center p-2 bg-red-100 text-red-700 rounded hover:bg-red-200 text-sm">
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

<?php include(__DIR__ . "/includes/inc-footer.php"); ?>