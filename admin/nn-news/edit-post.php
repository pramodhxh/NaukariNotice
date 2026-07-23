<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/nn-news-functions.php';

if (!nnNewsReady($conn)) die('Import the NN News database migration first.');
nnNewsSession();
if (empty($_SESSION['nn_news_admin_csrf'])) $_SESSION['nn_news_admin_csrf'] = bin2hex(random_bytes(24));
$adminCsrf = (string) $_SESSION['nn_news_admin_csrf'];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$post = [
    'category_id'=>0,'title'=>'','slug'=>'','excerpt'=>'','content'=>'','featured_image'=>'','featured_image_alt'=>'','gallery_images'=>'[]',
    'video_type'=>'none','video_url'=>'','author_name'=>'NaukariNotice Editorial Team','seo_title'=>'','seo_description'=>'',
    'publication_status'=>'draft','is_featured'=>0,'allow_comments'=>1,'published_at'=>''
];
if ($id > 0) {
    $stmt = $conn->prepare('SELECT * FROM nn_news_posts WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $id); $stmt->execute();
    $loaded = $stmt->get_result()->fetch_assoc();
    if (!$loaded) die('News post not found.');
    $post = $loaded;
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($adminCsrf, (string) ($_POST['csrf'] ?? ''))) die('Invalid request.');
    try {
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        if ($title === '' || $content === '') throw new RuntimeException('Title and article content are required.');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $slug = nnNewsUniqueSlug($conn, trim((string) ($_POST['slug'] ?? '')) ?: $title, $id);
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $imageAlt = trim((string) ($_POST['featured_image_alt'] ?? ''));
        $author = trim((string) ($_POST['author_name'] ?? '')) ?: 'NaukariNotice Editorial Team';
        $seoTitleValue = trim((string) ($_POST['seo_title'] ?? ''));
        $seoDescriptionValue = trim((string) ($_POST['seo_description'] ?? ''));
        $status = in_array($_POST['publication_status'] ?? '', ['draft','published'], true) ? $_POST['publication_status'] : 'draft';
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $allowComments = isset($_POST['allow_comments']) ? 1 : 0;
        $videoType = in_array($_POST['video_type'] ?? '', ['none','upload','youtube'], true) ? $_POST['video_type'] : 'none';
        $videoUrl = trim((string) ($_POST['video_url'] ?? ''));
        $featuredImage = (string) ($post['featured_image'] ?? '');
        if (isset($_POST['remove_image'])) $featuredImage = '';
        $newImage = nnNewsUpload($_FILES['featured_image'] ?? [], 'image');
        if ($newImage !== '') $featuredImage = $newImage;
        $gallery = json_decode((string) ($post['gallery_images'] ?? '[]'), true);
        if (!is_array($gallery)) $gallery = [];
        if (isset($_POST['remove_gallery'])) $gallery = [];
        if (isset($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
            foreach ($_FILES['gallery_images']['name'] as $index => $name) {
                if ((string) $name === '') continue;
                $galleryFile = [
                    'name' => $name,
                    'type' => $_FILES['gallery_images']['type'][$index] ?? '',
                    'tmp_name' => $_FILES['gallery_images']['tmp_name'][$index] ?? '',
                    'error' => $_FILES['gallery_images']['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $_FILES['gallery_images']['size'][$index] ?? 0,
                ];
                $uploadedGalleryImage = nnNewsUpload($galleryFile, 'image');
                if ($uploadedGalleryImage !== '') $gallery[] = $uploadedGalleryImage;
            }
        }
        $galleryJson = json_encode(array_values(array_unique($gallery)), JSON_UNESCAPED_SLASHES);
        if ($videoType === 'upload') {
            $newVideo = nnNewsUpload($_FILES['video_file'] ?? [], 'video');
            if ($newVideo !== '') $videoUrl = $newVideo;
            if ($videoUrl === '') throw new RuntimeException('Choose an MP4/WebM video or change the video type.');
        } elseif ($videoType === 'youtube') {
            if (nnNewsYoutubeEmbed($videoUrl) === '') throw new RuntimeException('Enter a valid YouTube URL.');
        } else {
            $videoUrl = '';
        }
        $publishedInput = trim((string) ($_POST['published_at'] ?? ''));
        $publishedAt = $publishedInput !== '' ? date('Y-m-d H:i:s', strtotime($publishedInput)) : ($status === 'published' ? date('Y-m-d H:i:s') : null);
        $conn->begin_transaction();
        if ($isFeatured) {
            $clear = $conn->prepare('UPDATE nn_news_posts SET is_featured=0 WHERE id<>?');
            $clear->bind_param('i', $id); $clear->execute();
        }
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE nn_news_posts SET category_id=NULLIF(?,0),title=?,slug=?,excerpt=?,content=?,featured_image=?,featured_image_alt=?,gallery_images=?,video_type=?,video_url=?,author_name=?,seo_title=?,seo_description=?,publication_status=?,is_featured=?,allow_comments=?,published_at=? WHERE id=?");
            $stmt->bind_param('isssssssssssssiisi', $categoryId,$title,$slug,$excerpt,$content,$featuredImage,$imageAlt,$galleryJson,$videoType,$videoUrl,$author,$seoTitleValue,$seoDescriptionValue,$status,$isFeatured,$allowComments,$publishedAt,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO nn_news_posts (category_id,title,slug,excerpt,content,featured_image,featured_image_alt,gallery_images,video_type,video_url,author_name,seo_title,seo_description,publication_status,is_featured,allow_comments,published_at) VALUES (NULLIF(?,0),?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('isssssssssssssiis', $categoryId,$title,$slug,$excerpt,$content,$featuredImage,$imageAlt,$galleryJson,$videoType,$videoUrl,$author,$seoTitleValue,$seoDescriptionValue,$status,$isFeatured,$allowComments,$publishedAt);
        }
        $stmt->execute();
        if ($id === 0) $id = (int) $stmt->insert_id;
        $conn->commit();
        header('Location: manage-posts.php?saved=1'); exit;
    } catch (Throwable $e) {
        if ($conn->errno === 0 || $conn->sqlstate !== '00000') { try { $conn->rollback(); } catch (Throwable $ignored) {} }
        $message = $e->getMessage();
        $post = array_merge($post, $_POST);
    }
}
$categories = $conn->query('SELECT id,name FROM nn_news_categories WHERE is_active=1 ORDER BY sort_order,name');
$pageTitle = $id > 0 ? 'Edit NN News' : 'Add NN News';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<style>
.nne-card{margin-bottom:16px;padding:19px;border:1px solid #dde4ee;border-radius:13px;background:#fff;box-shadow:0 6px 20px rgba(22,34,52,.055)}.nne-card h3{margin:0 0 15px;font-size:1.08rem;font-weight:800;color:#172033}.nne-editor{min-height:390px;padding:15px;border:1px solid #ced7e2;border-radius:0 0 7px 7px;background:#fff;overflow:auto}.nne-toolbar{display:flex;gap:5px;padding:7px;border:1px solid #ced7e2;border-bottom:0;border-radius:7px 7px 0 0;background:#f5f7fa}.nne-toolbar button{border:1px solid #d7dfe9;border-radius:4px;background:#fff}
</style>
<div class="container-fluid"><div class="d-flex justify-content-between mb-3"><div><h2 class="fw-bold mb-1"><?= $id?'Edit':'Add' ?> NN News</h2><p class="text-muted mb-0">Create the article, media, publication and SEO information.</p></div><a class="btn btn-outline-secondary align-self-start" href="manage-posts.php">Back</a></div>
<?php if($message):?><div class="alert alert-danger"><?= nnNewsEscape($message) ?></div><?php endif;?>
<form method="post" enctype="multipart/form-data" id="nnNewsEditorForm"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="csrf" value="<?= nnNewsEscape($adminCsrf) ?>">
<div class="nne-card"><h3>Article information</h3><div class="row g-3">
<div class="col-md-8"><label class="form-label fw-semibold">Title *</label><input class="form-control" name="title" id="nnNewsTitle" value="<?= nnNewsEscape($post['title']) ?>" required></div>
<div class="col-md-4"><label class="form-label fw-semibold">Category</label><select class="form-select" name="category_id"><option value="0">Uncategorised</option><?php while($cat=$categories->fetch_assoc()):?><option value="<?= (int)$cat['id'] ?>" <?= (int)$post['category_id']===(int)$cat['id']?'selected':'' ?>><?= nnNewsEscape($cat['name']) ?></option><?php endwhile;?></select></div>
<div class="col-md-8"><label class="form-label fw-semibold">Slug</label><input class="form-control" name="slug" id="nnNewsSlug" value="<?= nnNewsEscape($post['slug']) ?>" placeholder="Generated automatically from title"></div>
<div class="col-md-4"><label class="form-label fw-semibold">Author</label><input class="form-control" name="author_name" value="<?= nnNewsEscape($post['author_name']) ?>"></div>
<div class="col-12"><label class="form-label fw-semibold">Short summary</label><textarea class="form-control" name="excerpt" rows="3" maxlength="500"><?= nnNewsEscape($post['excerpt']) ?></textarea></div>
</div></div>
<div class="nne-card"><h3>Article content *</h3><div class="nne-toolbar"><button type="button" data-cmd="bold"><b>B</b></button><button type="button" data-cmd="italic"><i>I</i></button><button type="button" data-cmd="insertUnorderedList">• List</button><button type="button" data-block="h2">H2</button><button type="button" data-block="h3">H3</button><button type="button" id="nneLink">Link</button></div><div class="nne-editor" id="nneEditor" contenteditable="true"><?= (string)$post['content'] ?></div><textarea hidden name="content" id="nneContent"></textarea></div>
<div class="nne-card"><h3>Featured image and video</h3><div class="row g-3">
<div class="col-md-6"><label class="form-label fw-semibold">Featured image (JPG, PNG or WebP; max 5 MB)</label><input class="form-control" type="file" name="featured_image" accept=".jpg,.jpeg,.png,.webp"><?php if($post['featured_image']):?><div class="mt-2"><img src="../../<?= nnNewsEscape($post['featured_image']) ?>" style="max-width:220px;max-height:120px;object-fit:cover"><label class="d-block mt-1"><input type="checkbox" name="remove_image"> Remove current image</label></div><?php endif;?></div>
<div class="col-md-6"><label class="form-label fw-semibold">Image alt text</label><input class="form-control" name="featured_image_alt" value="<?= nnNewsEscape($post['featured_image_alt']) ?>"></div>
<div class="col-12"><label class="form-label fw-semibold">Additional article images (multiple selection; 5 MB each)</label><input class="form-control" type="file" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple><?php $existingGallery=json_decode((string)($post['gallery_images']??'[]'),true);if(is_array($existingGallery)&&$existingGallery):?><div class="d-flex gap-2 flex-wrap mt-2"><?php foreach($existingGallery as $galleryImage):?><img src="../../<?= nnNewsEscape($galleryImage) ?>" style="width:100px;height:65px;object-fit:cover;border-radius:6px"><?php endforeach;?></div><label class="d-block mt-1"><input type="checkbox" name="remove_gallery"> Remove all current additional images</label><?php endif;?></div>
<div class="col-md-4"><label class="form-label fw-semibold">Video type</label><select class="form-select" name="video_type" id="nneVideoType"><option value="none">No video</option><option value="youtube" <?= $post['video_type']==='youtube'?'selected':'' ?>>YouTube link</option><option value="upload" <?= $post['video_type']==='upload'?'selected':'' ?>>Upload short video</option></select></div>
<div class="col-md-8" id="nneVideoUrl"><label class="form-label fw-semibold">YouTube URL / current uploaded video</label><input class="form-control" name="video_url" value="<?= nnNewsEscape($post['video_url']) ?>"></div>
<div class="col-12" id="nneVideoUpload"><label class="form-label fw-semibold">MP4 or WebM video (max 20 MB)</label><input class="form-control" type="file" name="video_file" accept=".mp4,.webm"></div>
</div></div>
<div class="nne-card"><h3>Publishing and SEO</h3><div class="row g-3">
<div class="col-md-4"><label class="form-label fw-semibold">Status</label><select class="form-select" name="publication_status"><option value="draft">Draft</option><option value="published" <?= $post['publication_status']==='published'?'selected':'' ?>>Published</option></select></div>
<div class="col-md-4"><label class="form-label fw-semibold">Publish date/time</label><input class="form-control" type="datetime-local" name="published_at" value="<?= $post['published_at']?nnNewsEscape(date('Y-m-d\TH:i',strtotime($post['published_at']))):'' ?>"></div>
<div class="col-md-4 pt-md-4"><label class="me-3"><input type="checkbox" name="is_featured" <?= $post['is_featured']?'checked':'' ?>> Featured story</label><label><input type="checkbox" name="allow_comments" <?= $post['allow_comments']?'checked':'' ?>> Allow comments</label></div>
<div class="col-md-6"><label class="form-label fw-semibold">SEO title</label><input class="form-control" name="seo_title" maxlength="255" value="<?= nnNewsEscape($post['seo_title']) ?>"></div>
<div class="col-md-6"><label class="form-label fw-semibold">Meta description</label><textarea class="form-control" name="seo_description" maxlength="320" rows="2"><?= nnNewsEscape($post['seo_description']) ?></textarea></div>
</div></div>
<div class="d-flex gap-2 mb-4"><button class="btn btn-success btn-lg">Save News Post</button><a class="btn btn-outline-secondary btn-lg" href="manage-posts.php">Cancel</a></div>
</form></div>
<script>
(()=>{const form=document.getElementById('nnNewsEditorForm'),editor=document.getElementById('nneEditor'),content=document.getElementById('nneContent'),title=document.getElementById('nnNewsTitle'),slug=document.getElementById('nnNewsSlug');let manual=slug.value.trim()!=='';slug.addEventListener('input',()=>manual=slug.value.trim()!=='');title.addEventListener('input',()=>{if(!manual)slug.value=title.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')});document.querySelectorAll('[data-cmd]').forEach(b=>b.onclick=()=>document.execCommand(b.dataset.cmd));document.querySelectorAll('[data-block]').forEach(b=>b.onclick=()=>document.execCommand('formatBlock',false,b.dataset.block));document.getElementById('nneLink').onclick=()=>{const u=prompt('Enter link URL');if(u)document.execCommand('createLink',false,u)};form.addEventListener('submit',()=>content.value=editor.innerHTML.trim());const type=document.getElementById('nneVideoType'),upload=document.getElementById('nneVideoUpload'),url=document.getElementById('nneVideoUrl');function sync(){upload.style.display=type.value==='upload'?'block':'none';url.style.display=type.value==='none'?'none':'block'}type.onchange=sync;sync()})();
</script>
<?php include '../includes/footer.php'; ?>
