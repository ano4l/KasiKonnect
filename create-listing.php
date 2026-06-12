<?php
$pageTitle = 'Create Listing';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$errors = [];
$old = [
    'title' => '', 'description' => '', 'listing_type' => 'SALE', 'category_id' => '',
    'item_condition' => '', 'price' => '', 'swap_wanted_text' => '',
    'service_duration_minutes' => '60', 'service_price' => '', 'location_area' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        foreach ($old as $key => &$val) {
            $val = trim($_POST[$key] ?? '');
        }
        unset($val);

        if ($old['title'] === '') $errors[] = 'Title is required.';
        if ($old['description'] === '') $errors[] = 'Description is required.';
        if (!in_array($old['listing_type'], ['SALE', 'SWAP', 'TIME_SERVICE'], true)) $errors[] = 'Choose a valid listing type.';

        if ($old['listing_type'] === 'SALE' && (!is_numeric($old['price']) || $old['price'] < 0)) {
            $errors[] = 'Enter a valid price.';
        }
        if ($old['listing_type'] === 'SWAP' && $old['swap_wanted_text'] === '') {
            $errors[] = 'Describe what you want to swap for.';
        }
        if ($old['listing_type'] === 'TIME_SERVICE') {
            if (!is_numeric($old['service_price']) || $old['service_price'] < 0) $errors[] = 'Enter a valid service price.';
            if (!in_array($old['service_duration_minutes'], ['30','60','120'], true)) $errors[] = 'Choose a valid duration.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO listings
                    (user_id, category_id, title, description, listing_type, item_condition,
                     price, swap_wanted_text, service_duration_minutes, service_price, location_area)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                currentUserId(),
                $old['category_id'] ?: null,
                $old['title'],
                $old['description'],
                $old['listing_type'],
                $old['listing_type'] !== 'TIME_SERVICE' ? ($old['item_condition'] ?: null) : null,
                $old['listing_type'] === 'SALE' ? $old['price'] : null,
                $old['listing_type'] === 'SWAP' ? $old['swap_wanted_text'] : null,
                $old['listing_type'] === 'TIME_SERVICE' ? (int)$old['service_duration_minutes'] : null,
                $old['listing_type'] === 'TIME_SERVICE' ? $old['service_price'] : null,
                $old['location_area'] ?: null,
            ]);
            $listingId = (int)$db->lastInsertId();

            if (!empty($_FILES['images']['name'][0])) {
                $files = $_FILES['images'];
                $count = min(count($files['name']), MAX_IMAGES_PER_LISTING);
                for ($i = 0; $i < $count; $i++) {
                    $file = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    $result = uploadListingImage($file);
                    if ($result['success']) {
                        $stmtImg = $db->prepare(
                            'INSERT INTO listing_images (listing_id, file_path, is_primary, sort_order) VALUES (?, ?, ?, ?)'
                        );
                        $stmtImg->execute([$listingId, $result['path'], ($i === 0 ? 1 : 0), $i]);
                    }
                }
            }

            flashSuccess('Listing created successfully.');
            header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId);
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <h1>Create listing</h1>
        <p class="lead">Add a product, swap item, or bookable service for the KasiKonnect marketplace demo.</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" data-validate>
            <?= csrfField() ?>

            <div class="field-grid">
                <div class="form-group">
                    <label for="listing_type">Listing Type</label>
                    <select id="listing_type" name="listing_type" class="form-control" required>
                        <option value="SALE" <?= $old['listing_type']==='SALE'?'selected':'' ?>>Item for Sale</option>
                        <option value="SWAP" <?= $old['listing_type']==='SWAP'?'selected':'' ?>>Item for Swap</option>
                        <option value="TIME_SERVICE" <?= $old['listing_type']==='TIME_SERVICE'?'selected':'' ?>>Bookable Service</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $old['category_id']==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($old['title']) ?>" required maxlength="200" placeholder="Example: Fresh veggie box">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" required rows="4" placeholder="Describe the item or service clearly."><?= e($old['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="location_area">Location / Area</label>
                <input type="text" id="location_area" name="location_area" class="form-control" value="<?= e($old['location_area']) ?>" placeholder="Example: Soweto, Gauteng">
            </div>

            <div id="sale-fields">
                <div class="field-grid">
                    <div class="form-group">
                        <label for="price">Price (ZAR)</label>
                        <input type="number" id="price" name="price" class="form-control" value="<?= e($old['price']) ?>" min="0" step="0.01" data-positive placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label for="item_condition">Condition</label>
                        <select id="item_condition" name="item_condition" class="form-control">
                            <option value="">Select condition</option>
                            <?php foreach (['new','used','good','fair'] as $condition): ?>
                                <option value="<?= $condition ?>" <?= $old['item_condition']===$condition?'selected':'' ?>><?= ucfirst($condition) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div id="swap-fields" class="hidden">
                <div class="form-group">
                    <label for="swap_wanted_text">What do you want in exchange?</label>
                    <textarea id="swap_wanted_text" name="swap_wanted_text" class="form-control" rows="2" placeholder="Example: Looking for a microwave or small fridge."><?= e($old['swap_wanted_text']) ?></textarea>
                </div>
            </div>

            <div id="time-fields" class="hidden">
                <div class="field-grid">
                    <div class="form-group">
                        <label for="service_duration_minutes">Session Duration</label>
                        <select id="service_duration_minutes" name="service_duration_minutes" class="form-control">
                            <option value="30" <?= $old['service_duration_minutes']==='30'?'selected':'' ?>>30 minutes</option>
                            <option value="60" <?= $old['service_duration_minutes']==='60'?'selected':'' ?>>1 hour</option>
                            <option value="120" <?= $old['service_duration_minutes']==='120'?'selected':'' ?>>2 hours</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="service_price">Price per Session (ZAR)</label>
                        <input type="number" id="service_price" name="service_price" class="form-control" value="<?= e($old['service_price']) ?>" min="0" step="0.01" data-positive placeholder="0.00">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="listing_images">Photos (max 5, 2 MB each)</label>
                <input type="file" id="listing_images" name="images[]" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                <div id="image-preview" class="d-flex gap-1 flex-wrap mt-1"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Listing</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
