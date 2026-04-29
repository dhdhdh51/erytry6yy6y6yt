<?php
require_once __DIR__.'/../config.php';
$admin = requireAdmin();

$msg = $err = '';
$editExam = null;
$db = getDB();

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $action=$_POST['action']??'';

    if($action==='save'){
        $d=[
            'category_id'   =>(int)$_POST['category_id'],
            'title'         =>trim($_POST['title']??''),
            'title_en'      =>trim($_POST['title_en']??''),
            'slug'          =>trim($_POST['slug']??'') ?: slug(trim($_POST['title']??'')),
            'description'   =>trim($_POST['description']??''),
            'description_en'=>trim($_POST['description_en']??''),
            'duration_minutes'=>(int)($_POST['duration_minutes']??60),
            'total_marks'   =>(int)($_POST['total_marks']??100),
            'pass_marks'    =>(int)($_POST['pass_marks']??35),
            'is_active'     =>isset($_POST['is_active'])?1:0,
            'is_free'       =>isset($_POST['is_free'])?1:0,
            'show_explanation'=>isset($_POST['show_explanation'])?1:0,
            'meta_title'    =>trim($_POST['meta_title']??''),
            'meta_desc'     =>trim($_POST['meta_desc']??''),
            'meta_keywords' =>trim($_POST['meta_keywords']??''),
        ];
        $id=(int)($_POST['id']??0);
        if(!$d['title']){ $err='Exam title required.'; }
        elseif(!$d['category_id']){ $err='Select a category.'; }
        else {
            if($id){
                $db->prepare("UPDATE exams SET category_id=?,title=?,title_en=?,slug=?,description=?,description_en=?,duration_minutes=?,total_marks=?,pass_marks=?,is_active=?,is_free=?,show_explanation=?,meta_title=?,meta_desc=?,meta_keywords=? WHERE id=?")
                    ->execute(array_merge(array_values($d), [$id]));
                $msg='Exam updated.';
            } else {
                $db->prepare("INSERT INTO exams(category_id,title,title_en,slug,description,description_en,duration_minutes,total_marks,pass_marks,is_active,is_free,show_explanation,meta_title,meta_desc,meta_keywords) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($d));
                $msg='Exam created.';
            }
        }
    }

    if($action==='delete'){
        $id=(int)$_POST['id'];
        $db->prepare("DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM attempts WHERE exam_id=?)")->execute([$id]);
        $db->prepare("DELETE FROM attempts WHERE exam_id=?")->execute([$id]);
        $db->prepare("DELETE FROM questions WHERE exam_id=?")->execute([$id]);
        $db->prepare("DELETE FROM exams WHERE id=?")->execute([$id]);
        $msg='Exam deleted.';
    }

    if($action==='clone'){
        $id=(int)$_POST['id'];
        $src=$db->prepare("SELECT * FROM exams WHERE id=?");$src->execute([$id]);$src=$src->fetch();
        if($src){
            $newTitle=$src['title'].' (Copy)';
            $newSlug=$src['slug'].'-copy-'.time();
            $db->prepare("INSERT INTO exams(category_id,title,title_en,slug,description,description_en,duration_minutes,total_marks,pass_marks,is_active,is_free,show_explanation,meta_title,meta_desc,meta_keywords) VALUES(?,?,?,?,?,?,?,?,?,0,?,?,?,?,?)")
                ->execute([$src['category_id'],$newTitle,$src['title_en'],$newSlug,$src['description'],$src['description_en'],$src['duration_minutes'],$src['total_marks'],$src['pass_marks'],$src['is_free'],$src['show_explanation'],$src['meta_title'],$src['meta_desc'],$src['meta_keywords']]);
            $newId=$db->lastInsertId();
            // Clone questions
            $qs=$db->prepare("SELECT * FROM questions WHERE exam_id=?");$qs->execute([$id]);
            foreach($qs->fetchAll() as $q){
                $db->prepare("INSERT INTO questions(exam_id,question_text,question_text_en,option_a,option_b,option_c,option_d,option_a_en,option_b_en,option_c_en,option_d_en,correct_option,explanation,explanation_en,marks,sort_order) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$newId,$q['question_text'],$q['question_text_en'],$q['option_a'],$q['option_b'],$q['option_c'],$q['option_d'],$q['option_a_en'],$q['option_b_en'],$q['option_c_en'],$q['option_d_en'],$q['correct_option'],$q['explanation'],$q['explanation_en'],$q['marks'],$q['sort_order']]);
            }
            $msg='Exam cloned successfully.';
        }
    }

    if($action==='toggle'){
        $id=(int)$_POST['id'];
        $db->prepare("UPDATE exams SET is_active=NOT is_active WHERE id=?")->execute([$id]);
        $msg='Status updated.';
    }
}

if(isset($_GET['edit'])){
    $editExam=$db->prepare("SELECT * FROM exams WHERE id=?");
    $editExam->execute([(int)$_GET['edit']]);
    $editExam=$editExam->fetch();
}

$categories=$db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();
$exams=$db->query("
    SELECT e.*,c.name as cat_name,(SELECT COUNT(*) FROM questions WHERE exam_id=e.id) as q_count,
           (SELECT COUNT(*) FROM attempts WHERE exam_id=e.id AND status='completed') as att_count
    FROM exams e LEFT JOIN categories c ON e.category_id=c.id
    ORDER BY e.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Exams – Admin | ExamPortal</title>
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<?php require __DIR__.'/includes/sidebar.php'; ?>
<div class="admin-main">
    <div class="page-header">
        <h2>Exams</h2>
        <p>Exams add/edit/delete करें</p>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= h($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= h($err) ?></div><?php endif; ?>

    <!-- Add/Edit Form -->
    <div class="panel">
        <div class="panel-head"><h3><?= $editExam?'Edit Exam':'Add New Exam' ?></h3>
            <?php if($editExam): ?><a href="exams.php" class="btn btn-sm btn-secondary"><i class="bi bi-plus"></i> Add New</a><?php endif; ?>
        </div>
        <div class="panel-body">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editExam['id']??0) ?>">

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label>Title (Hindi) *</label>
                        <input type="text" name="title" class="form-control" required placeholder="जैसे: UP पुलिस कांस्टेबल 2024" value="<?= h($editExam['title']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label>Title (English)</label>
                        <input type="text" name="title_en" class="form-control" placeholder="UP Police Constable 2024" value="<?= h($editExam['title_en']??'') ?>">
                    </div>
                </div>

                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($editExam['category_id']??'')==$cat['id']?'selected':'' ?>><?= h($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Slug</label>
                        <input type="text" name="slug" class="form-control" placeholder="auto-generated" value="<?= h($editExam['slug']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label>Duration (minutes)</label>
                        <input type="number" name="duration_minutes" class="form-control" value="<?= (int)($editExam['duration_minutes']??60) ?>" min="1" max="600">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label>Total Marks</label>
                        <input type="number" name="total_marks" class="form-control" value="<?= (int)($editExam['total_marks']??100) ?>" min="1">
                    </div>
                    <div class="form-group">
                        <label>Pass Marks</label>
                        <input type="number" name="pass_marks" class="form-control" value="<?= (int)($editExam['pass_marks']??35) ?>" min="1">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label>Description (Hindi)</label>
                        <textarea name="description" class="form-control"><?= h($editExam['description']??'') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Description (English)</label>
                        <textarea name="description_en" class="form-control"><?= h($editExam['description_en']??'') ?></textarea>
                    </div>
                </div>

                <!-- SEO -->
                <div style="border-top:1px solid #eee;padding-top:16px;margin-top:4px">
                    <div style="font-size:13px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px">SEO Fields</div>
                    <div class="form-row form-row-3">
                        <div class="form-group">
                            <label>Meta Title</label>
                            <input type="text" name="meta_title" class="form-control" value="<?= h($editExam['meta_title']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label>Meta Description</label>
                            <input type="text" name="meta_desc" class="form-control" value="<?= h($editExam['meta_desc']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label>Meta Keywords</label>
                            <input type="text" name="meta_keywords" class="form-control" value="<?= h($editExam['meta_keywords']??'') ?>">
                        </div>
                    </div>
                </div>

                <!-- Toggles -->
                <div style="display:flex;gap:24px;flex-wrap:wrap;margin-bottom:16px">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
                        <input type="checkbox" name="is_active" value="1" <?= ($editExam['is_active']??1)?'checked':'' ?>> Active
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
                        <input type="checkbox" name="is_free" value="1" <?= ($editExam['is_free']??0)?'checked':'' ?>> Free Exam
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
                        <input type="checkbox" name="show_explanation" value="1" <?= ($editExam['show_explanation']??1)?'checked':'' ?>> Show Explanation
                    </label>
                </div>

                <div style="display:flex;gap:10px">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $editExam?'Update':'Create' ?> Exam</button>
                    <?php if($editExam): ?><a href="exams.php" class="btn btn-secondary"><i class="bi bi-x"></i> Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Exams Table -->
    <div class="panel">
        <div class="panel-head"><h3>All Exams (<?= count($exams) ?>)</h3></div>
        <div style="overflow-x:auto">
            <table class="admin-table">
                <thead>
                    <tr><th>Exam</th><th>Category</th><th>Duration</th><th>Questions</th><th>Attempts</th><th>Type</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach($exams as $exam): ?>
                <tr>
                    <td>
                        <strong><?= h($exam['title']) ?></strong>
                        <?php if($exam['title_en']): ?><br><small style="color:#888"><?= h($exam['title_en']) ?></small><?php endif; ?>
                    </td>
                    <td><?= h($exam['cat_name']??'-') ?></td>
                    <td><?= $exam['duration_minutes'] ?> min</td>
                    <td><a href="questions.php?exam_id=<?= $exam['id'] ?>"><?= $exam['q_count'] ?></a></td>
                    <td><?= $exam['att_count'] ?></td>
                    <td><?= $exam['is_free']?'<span class="badge badge-success">Free</span>':'<span class="badge badge-warning">Paid</span>' ?></td>
                    <td>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $exam['id'] ?>">
                            <button type="submit" class="badge <?= $exam['is_active']?'badge-success':'badge-danger' ?>" style="cursor:pointer;border:none"><?= $exam['is_active']?'Active':'Inactive' ?></button>
                        </form>
                    </td>
                    <td style="white-space:nowrap">
                        <a href="exams.php?edit=<?= $exam['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="questions.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-secondary"><i class="bi bi-question-circle"></i></a>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="clone">
                            <input type="hidden" name="id" value="<?= $exam['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline" title="Clone"><i class="bi bi-copy"></i></button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this exam and ALL its questions?')">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $exam['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$exams): ?><tr><td colspan="8" style="text-align:center;color:#aaa;padding:24px">No exams yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
