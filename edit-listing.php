<?php
$pageTitle = 'Edit Listing';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM listings WHERE id = ? AND user_id = ?');
$stmt->execute([$id, currentUserId()]);
$listing = $stmt->fetch();

if (!$listing) {
    flashError('Listing not found or you do not own it.');
    header('Location: ' . BASE_URL . '/my-listings.php');
    exit;
}

$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$images = getListingImages($id);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = $_POST['category_id'] ?? null;
        $condition = $_POST['item_condition'] ?? null;
        $price = $_POST['price'] ?? null;
        $swapText = trim($_POST['swap_wanted_text'] ?? '');
        $sDuration = $_POST['service_duration_minutes'] ?? null;
        $sPrice = $_POST['service_price'] ?? null;
        $location = trim($_POST['location_area'] ?? '');

        if ($title === '') {
            $errors[] = 'Title is required.';
        }
        if ($description === '') {
            $errors[] = 'Description is required.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'UPDATE listings SET
                    title = ?, description = ?, category_id = ?, item_condition = ?,
                    price = ?, swap_wanted_text = ?, service_duration_minutes = ?,
                    service_price = ?, location_area = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $title,
                $description,
                $categoryId ?: null,
                $listing['listing_type'] !== 'TIME_SERVICE' ? ($condition ?: null) : null,
                $listing['listing_type'] === 'SALE' ? $price : null,
                $listing['listing_type'] === 'SWAP' ? $swapText : null,
                $listing['listing_type'] === 'TIME_SERVICE' ? (int)$sDuration : null,
                $listing['listing_type'] === 'TIME_SERVICE' ? $sPrice : null,
                $location ?: null,
                $id,
            ]);

            if (!empty($_FILES['images']['name'][0])) {
                $files = $_FILES['images'];
                $existing = count($images);
                $count = min(count($files['name']), MAX_IMAGES_PER_LISTING - $existing);
                for ($i = 0; $i < $count; $i++) {
                    $file = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i],
                    ];
                    $result = uploadListingImage($file);
                    if ($result['success']) {
                        $stmtImg = $db->prepare(
                            'INSERT INTO listing_images (listing_id, file_path, sort_order) VALUES (?, ?, ?)'
                        );
                        $stmtImg->execute([$id, $result['path'], $existing + $i]);
                    }
                }
            }

            if (!empty($_POST['delete_images'])) {
                foreach ($_POST['delete_images'] as $imgId) {
                    $stmtDel = $db->prepare('DELETE FROM listing_images WHERE id = ? AND listing_id = ?');
                    $stmtDel->execute([(int)$imgId, $id]);
                }
            }

            flashSuccess('Listing updated.');
            header('Location: ' . BASE_URL . '/listing.php?id=' . $id);
            exit;
        }

        $listing['title'] = $title;
        $listing['description'] = $description;
        $listing['category_id'] = $categoryId;
        $listing['item_condition'] = $condition;
        $listing['price'] = $price;
        $listing['swap_wanted_text'] = $swapText;
        $listing['service_duration_minutes'] = $sDuration;
        $listing['service_price'] = $sPrice;
        $listing['location_area'] = $location;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <div class="eyebrow">Listing workspace</div>
        <h1>Edit Listing</h1>
        <p class="lead">Tune the details, price, location, and images without changing the listing type.</p>
        <p class="text-muted mb-2">Type: <?= listingTypeBadge($listing['listing_type']) ?> (cannot be changed)</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" data-validate>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="field-grid">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">Select</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $listing['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="location_area">Location / Area</label>
                    <input type="text" id="location_area" name="location_area" class="form-control"
                           value="<?= e($listing['location_area'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" class="form-control"
                       value="<?= e($listing['title']) ?>" required maxlength="200">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" required rows="4"><?= e($listing['description']) ?></textarea>
            </div>

            <?php if ($listing['listing_type'] === 'SALE'): ?>
                <div class="field-grid">
                    <div class="form-group">
                        <label for="price">Price (ZAR)</label>
                        <input type="number" id="price" name="price" class="form-control"
                               value="<?= e($listing['price'] ?? '') ?>" min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label for="item_condition">Condition</label>
                        <select id="item_condition" name="item_condition" class="form-control">
                            <option value="">Select</option>
                            <?php foreach (['new', 'used', 'good', 'fair'] as $c): ?>
                                <option value="<?= $c ?>" <?= ($listing['item_condition'] ?? '') === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php elseif ($listing['listing_type'] === 'SWAP'): ?>
                <div class="form-group">
                    <label for="swap_wanted_text">What do you want in exchange?</label>
                    <textarea id="swap_wanted_text" name="swap_wanted_text" class="form-control" rows="2"><?= e($listing['swap_wanted_text'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="item_condition">Condition</label>
                    <select id="item_condition" name="item_condition" class="form-control">
                        <option value="">Select</option>
                        <?php foreach (['new', 'used', 'good', 'fair'] as $c): ?>
                            <option value="<?= $c ?>" <?= ($listing['item_condition'] ?? '') === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php elseif ($listing['listing_type'] === 'TIME_SERVICE'): ?>
                <div class="field-grid">
                    <div class="form-group">
                        <label for="service_duration_minutes">Session Duration</label>
                        <select id="service_duration_minutes" name="service_duration_minutes" class="form-control">
                            <?php foreach ([30, 60, 120] as $d): ?>
                                <option value="<?= $d ?>" <?= (int)($listing['service_duration_minutes'] ?? 60) === $d ? 'selected' : '' ?>><?= $d ?> min</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="service_price">Price per Session (ZAR)</label>
                        <input type="number" id="service_price" name="service_price" class="form-control"
                               value="<?= e($listing['service_price'] ?? '') ?>" min="0" step="0.01">
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($images)): ?>
                <div class="form-group">
                    <label>Current Images (check to remove)</label>
                    <div class="d-flex gap-1 flex-wrap">
                        <?php foreach ($images as $img): ?>
                            <label class="image-check">
                                <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>">
                                <img src="<?= BASE_URL ?>/<?= e($img['file_path']) ?>" alt="">
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="listing_images">Add More Photos</label>
                <input type="file" id="listing_images" name="images[]" class="form-control"
                       accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                <div id="image-preview" class="d-flex gap-1 flex-wrap mt-1"></div>
            </div>

            <div class="d-flex gap-1">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="<?= BASE_URL ?>/listing.php?id=<?= $id ?>" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
