<?php
require_once __DIR__.'/../config.php';
$admin = requireAdmin();

$msg = $err = '';
$editCat = null;
$db = getDB();

// Handle POST
if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $action = $_POST['action']??'';

    if($action==='save'){
        $name    = trim($_POST['name']??'');
        $name_en = trim($_POST['name_en']??'');
        $slug    = trim($_POST['slug']??'') ?: slug($name);
        $desc    = trim($_POST['description']??'');
        $desc_en = trim($_POST['description_en']??'');
        $icon    = trim($_POST['icon']??'bi bi-book');
        $color   = trim($_POST['color']??'#c0392b');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $id      = (int)($_POST['id']??0);

        if(!$name){ $err='Category name (Hindi) required.'; }
        else {
            if($id){
                $db->prepare("UPDATE categories SET name=?,name_en=?,slug=?,description=?,description_en=?,icon=?,color=?,is_active=? WHERE id=?")
                    ->execute([$name,$name_en,$slug,$desc,$desc_en,$icon,$color,$is_active,$id]);
                $msg = 'Category updated successfully.';
            } else {
                $db->prepare("INSERT INTO categories (name,name_en,slug,description,description_en,icon,color,is_active) VALUES(?,?,?,?,?,?,?,?)")
                    ->execute([$name,$name_en,$slug,$desc,$desc_en,$icon,$color,$is_active]);
                $msg = 'Category added successfully.';
            }
        }
    }

    if($action==='delete'){
        $id=(int)$_POST['id'];
        $examCount=$db->prepare("SELECT COUNT(*) FROM exams WHERE category_id=?");
        $examCount->execute([$id]);
        if($examCount->fetchColumn()>0){
            $err='Cannot delete: exams exist in this category.';
        } else {
            $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            $msg='Category deleted.';
        }
    }

    if($action==='toggle'){
        $id=(int)$_POST['id'];
        $db->prepare("UPDATE categories SET is_active=NOT is_active WHERE id=?")->execute([$id]);
        $msg='Status updated.';
    }
}

if(isset($_GET['edit'])){
    $editCat=$db->prepare("SELECT * FROM categories WHERE id=?");
    $editCat->execute([(int)$_GET['edit']]);
    $editCat=$editCat->fetch();
}

$categories=$db->query("SELECT c.*,(SELECT COUNT(*) FROM exams WHERE category_id=c.id) as exam_count FROM categories ORDER BY c.id DESC")->fetchAll();

$colorOptions=['#c0392b','#1e3a5f','#138a4f','#f59e0b','#7b1fa2','#00838f','#e67e22','#2980b9','#16a085','#8e44ad'];
$iconOptions=['bi bi-shield-fill','bi bi-book-fill','bi bi-person-fill','bi bi-train-front-fill','bi bi-award-fill','bi bi-mortarboard-fill','bi bi-graph-up-arrow','bi bi-briefcase-fill','bi bi-cpu-fill','bi bi-calculator-fill'];
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Categories – Admin | ExamPortal</title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<?php require __DIR__.'/includes/sidebar.php'; ?>
<div class="admin-main">
    <div class="page-header">
        <h2>Categories</h2>
        <p>Exam categories manage करें</p>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= h($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= h($err) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:400px 1fr;gap:24px;align-items:start" class="cat-grid">

        <!-- Add/Edit Form -->
        <div class="panel">
            <div class="panel-head"><h3><?= $editCat ? 'Edit Category' : 'Add Category' ?></h3></div>
            <div class="panel-body">
                <form method="post" id="catForm">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($editCat['id']??0) ?>">

                    <div class="form-group">
                        <label>Name (Hindi) *</label>
                        <input type="text" name="name" class="form-control" required placeholder="जैसे: UP पुलिस" value="<?= h($editCat['name']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label>Name (English)</label>
                        <input type="text" name="name_en" class="form-control" placeholder="e.g. UP Police" value="<?= h($editCat['name_en']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label>Slug <span class="form-hint">(auto-generate if blank)</span></label>
                        <input type="text" name="slug" class="form-control" placeholder="up-police" value="<?= h($editCat['slug']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label>Description (Hindi)</label>
                        <textarea name="description" class="form-control" rows="2"><?= h($editCat['description']??'') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Description (English)</label>
                        <textarea name="description_en" class="form-control" rows="2"><?= h($editCat['description_en']??'') ?></textarea>
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label>Icon (Bootstrap Icon class)</label>
                            <input type="text" name="icon" id="iconInput" class="form-control" placeholder="bi bi-shield-fill" value="<?= h($editCat['icon']??'bi bi-book-fill') ?>">
                            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px">
                                <?php foreach($iconOptions as $ico): ?>
                                <span onclick="document.getElementById('iconInput').value='<?= $ico ?>'" style="cursor:pointer;padding:6px;border:1.5px solid #eee;border-radius:6px;font-size:18px" title="<?= $ico ?>"><i class="<?= $ico ?>"></i></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Color</label>
                            <input type="text" name="color" id="colorInput" class="form-control" value="<?= h($editCat['color']??'#c0392b') ?>">
                            <div class="color-swatches">
                                <?php foreach($colorOptions as $c): ?>
                                <div class="color-swatch <?= ($editCat['color']??'#c0392b')===$c?'selected':'' ?>" style="background:<?= $c ?>" onclick="document.getElementById('colorInput').value='<?= $c ?>';document.querySelectorAll('.color-swatch').forEach(s=>s.classList.remove('selected'));this.classList.add('selected')"></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="display:flex;align-items:center;gap:8px">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?= ($editCat['is_active']??1)?'checked':'' ?>>
                        <label for="is_active" style="margin-bottom:0">Active</label>
                    </div>

                    <div style="display:flex;gap:10px">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $editCat?'Update':'Add' ?> Category</button>
                        <?php if($editCat): ?><a href="categories.php" class="btn btn-secondary"><i class="bi bi-x"></i> Cancel</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Categories List -->
        <div class="panel">
            <div class="panel-head"><h3>All Categories (<?= count($categories) ?>)</h3></div>
            <div class="panel-body" style="padding:0">
                <table class="admin-table">
                    <thead>
                        <tr><th>Category</th><th>Exams</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($categories as $cat): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:36px;height:36px;border-radius:8px;background:<?= h($cat['color']) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px">
                                    <i class="<?= h($cat['icon']) ?>"></i>
                                </div>
                                <div>
                                    <strong><?= h($cat['name']) ?></strong>
                                    <?php if($cat['name_en']): ?><br><small style="color:#888"><?= h($cat['name_en']) ?></small><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= $cat['exam_count'] ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="badge <?= $cat['is_active']?'badge-success':'badge-danger' ?>" style="cursor:pointer;border:none">
                                    <?= $cat['is_active']?'Active':'Inactive' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this category?')">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(!$categories): ?><tr><td colspan="4" style="text-align:center;color:#aaa;padding:24px">No categories yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<style>@media(max-width:900px){.cat-grid{grid-template-columns:1fr!important}}</style>
</body>
</html>
