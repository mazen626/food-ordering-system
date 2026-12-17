<?php
require "db.php";

$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search   = isset($_GET['search']) ? trim($_GET['search']) : "";

$categories = $pdo->query("SELECT category_id, name FROM categories ORDER BY name")
                  ->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT m.item_id, m.name, m.description, m.price, c.name AS category
        FROM menu_items m
        JOIN categories c ON c.category_id = m.category_id
        WHERE m.available = 1";
$params = [];

if ($category > 0) {
    $sql .= " AND m.category_id = :category";
    $params[':category'] = $category;
}
if ($search !== "") {
    $sql .= " AND (m.name LIKE :search OR m.description LIKE :search)";
    $params[':search'] = "%" . $search . "%";
}
$sql .= " ORDER BY c.name, m.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Browse Menu</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; padding: 0 15px; }
    form { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
    input, select, button { padding: 8px; font-size: 16px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
    .card { border: 1px solid #ddd; border-radius: 8px; padding: 15px; }
    .card h3 { margin: 0 0 5px; }
    .cat { color: #888; font-size: 14px; }
    .price { font-weight: bold; color: #2a7d2a; }
  </style>
</head>
<body>
  <h1>Our Menu</h1>

  <form method="GET" action="menu.php">
    <input type="text" name="search" placeholder="Search the menu..."
           value="<?= htmlspecialchars($search) ?>">

    <select name="category">
      <option value="0">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['category_id'] ?>"
          <?= $category == $c['category_id'] ? "selected" : "" ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="submit">Search</button>
    <a href="menu.php"><button type="button">Reset</button></a>
  </form>

  <?php if (count($items) === 0): ?>
    <p>No items found.</p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($items as $item): ?>
        <div class="card">
          <h3><?= htmlspecialchars($item['name']) ?></h3>
          <div class="cat"><?= htmlspecialchars($item['category']) ?></div>
          <p><?= htmlspecialchars($item['description']) ?></p>
          <div class="price"><?= number_format($item['price'], 2) ?> SAR</div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</body>
</html>
