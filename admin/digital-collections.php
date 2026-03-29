<?php
$current_page = 'digital';
$page_title = 'Document Management System';
require_once 'template_start.php';

$message = '';
$error = '';

function uploadFile($file, $upload_dir = '../uploads/documents/') {
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_types = [
            'application/pdf', 
            'application/epub+zip', 
            'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg', 
            'image/png',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip'
        ];
        $max_size = 100 * 1024 * 1024;
        
        if ($file['size'] > $max_size) {
            return ['error' => 'File too large. Maximum size is 100MB.'];
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_name = 'doc_' . time() . '_' . uniqid() . '.' . strtolower($ext);
        
        $full_upload_dir = __DIR__ . '/' . $upload_dir;
        if (!is_dir($full_upload_dir)) {
            mkdir($full_upload_dir, 0755, true);
        }
        
        $destination = $full_upload_dir . $new_name;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return [
                'path' => $upload_dir . $new_name, 
                'name' => $file['name'],
                'size' => $file['size'],
                'type' => $mime_type
            ];
        }
    }
    return ['error' => 'Upload failed'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add_folder') {
            $db->insert('document_folders', [
                'name' => trim($_POST['name']),
                'parent_id' => !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null,
                'description' => trim($_POST['description']),
                'color' => $_POST['color'] ?? '#dc2626',
                'created_by' => $_SESSION['user_id']
            ]);
            $message = 'Folder created successfully!';
        }
        elseif ($action === 'add') {
            $file_path = '';
            $file_name = '';
            $file_size = 0;
            $file_type = '';
            
            if (isset($_FILES['document']) && $_FILES['document']['size'] > 0) {
                $upload_result = uploadFile($_FILES['document']);
                if (isset($upload_result['error'])) {
                    $error = $upload_result['error'];
                } else {
                    $file_path = $upload_result['path'];
                    $file_name = $upload_result['name'];
                    $file_size = $upload_result['size'];
                    $file_type = $upload_result['type'];
                }
            }
            
            if (!$error) {
                $doc_id = $db->insert('digital_collections', [
                    'title' => trim($_POST['title']),
                    'description' => trim($_POST['description']),
                    'folder_id' => !empty($_POST['folder_id']) ? intval($_POST['folder_id']) : null,
                    'collection_type' => $_POST['collection_type'],
                    'author_name' => trim($_POST['author_name']),
                    'year' => intval($_POST['year']) ?: null,
                    'subject' => trim($_POST['subject']),
                    'keywords' => trim($_POST['keywords']),
                    'language' => $_POST['language'] ?? 'English',
                    'doi' => trim($_POST['doi']) ?: null,
                    'access_type' => $_POST['access_type'],
                    'file_path' => $file_path,
                    'file_name' => $file_name,
                    'file_size' => $file_size,
                    'file_type' => $file_type,
                    'status' => $_POST['status'] ?? 'draft',
                    'created_by' => $_SESSION['user_id']
                ]);
                
                if ($file_path) {
                    $db->insert('document_versions', [
                        'document_id' => $doc_id,
                        'version_number' => 1,
                        'file_path' => $file_path,
                        'file_name' => $file_name,
                        'file_size' => $file_size,
                        'changes' => 'Initial version',
                        'uploaded_by' => $_SESSION['user_id']
                    ]);
                }
                
                $message = 'Document added successfully!';
            }
        }
        elseif ($action === 'upload_version') {
            $doc_id = intval($_POST['document_id']);
            $doc = $db->fetchOne("SELECT * FROM digital_collections WHERE id = ?", [$doc_id]);
            
            if ($doc && isset($_FILES['new_version']) && $_FILES['new_version']['size'] > 0) {
                $upload_result = uploadFile($_FILES['new_version']);
                if (!isset($upload_result['error'])) {
                    $new_version = ($doc['version'] ?? 1) + 1;
                    
                    $db->update('digital_collections', [
                        'file_path' => $upload_result['path'],
                        'file_name' => $upload_result['name'],
                        'file_size' => $upload_result['size'],
                        'file_type' => $upload_result['type'],
                        'version' => $new_version,
                        'updated_at' => date('Y-m-d H:i:s')
                    ], 'id = ?', [$doc_id]);
                    
                    $db->insert('document_versions', [
                        'document_id' => $doc_id,
                        'version_number' => $new_version,
                        'file_path' => $upload_result['path'],
                        'file_name' => $upload_result['name'],
                        'file_size' => $upload_result['size'],
                        'changes' => trim($_POST['changes']) ?: 'New version uploaded',
                        'uploaded_by' => $_SESSION['user_id']
                    ]);
                    
                    $message = "Version {$new_version} uploaded successfully!";
                } else {
                    $error = $upload_result['error'];
                }
            }
        }
        elseif ($action === 'delete') {
            $item = $db->fetchOne("SELECT file_path FROM digital_collections WHERE id = ?", [intval($_POST['id'])]);
            if ($item && $item['file_path']) {
                $full_path = __DIR__ . '/' . $item['file_path'];
                if (file_exists($full_path)) unlink($full_path);
            }
            $db->delete('digital_collections', 'id = ?', [intval($_POST['id'])]);
            $message = 'Document deleted!';
        }
        elseif ($action === 'delete_folder') {
            $db->delete('document_folders', 'id = ?', [intval($_POST['id'])]);
            $message = 'Folder deleted!';
        }
        elseif ($action === 'update_status') {
            $db->update('digital_collections', ['status' => $_POST['status']], 'id = ?', [intval($_POST['id'])]);
            $message = 'Status updated!';
        }
    }
}

$folders = $db->fetchAll("SELECT * FROM document_folders ORDER BY sort_order, name");
$selected_folder = isset($_GET['folder']) ? intval($_GET['folder']) : null;

$where = "WHERE 1=1";
$params = [];
if ($selected_folder) {
    $where .= " AND folder_id = ?";
    $params[] = $selected_folder;
}

$documents = $db->fetchAll("SELECT d.*, u.name as uploaded_by_name, f.name as folder_name 
    FROM digital_collections d 
    LEFT JOIN users u ON d.created_by = u.id 
    LEFT JOIN document_folders f ON d.folder_id = f.id 
    {$where} 
    ORDER BY d.created_at DESC", $params);

$stats['total'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections")['c'];
$stats['published'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'published'")['c'];
$stats['draft'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'draft'")['c'];
$stats['pending'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'pending_review'")['c'];
$stats['downloads'] = $db->fetchOne("SELECT SUM(download_count) as c FROM digital_collections")['c'] ?? 0;
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-folder-open"></i> Document Management System</h1>
        <p class="breadcrumb">Home / Services / Document Management</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('addFolderModal')" class="btn" style="background:#3b82f6;color:white;"><i class="fas fa-folder-plus"></i> New Folder</button>
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Document</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card info">
        <h3><i class="fas fa-file-alt"></i> Total Documents</h3>
        <div class="number"><?= $stats['total'] ?></div>
    </div>
    <div class="stat-card success">
        <h3><i class="fas fa-check-circle"></i> Published</h3>
        <div class="number"><?= $stats['published'] ?></div>
    </div>
    <div class="stat-card">
        <h3><i class="fas fa-clock"></i> Pending Review</h3>
        <div class="number"><?= $stats['pending'] ?></div>
    </div>
    <div class="stat-card warning">
        <h3><i class="fas fa-download"></i> Downloads</h3>
        <div class="number"><?= number_format($stats['downloads']) ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;">
    <div class="admin-card" style="height:fit-content;">
        <div class="card-header">
            <h3><i class="fas fa-folder-tree"></i> Folders</h3>
        </div>
        <div style="padding:10px;">
            <a href="digital-collections.php" style="display:flex;align-items:center;gap:10px;padding:12px;border-radius:8px;color:<?= !$selected_folder ? 'var(--primary)' : 'var(--gray-600)' ?>;background:<?= !$selected_folder ? 'var(--primary-light)' : 'transparent' ?>;text-decoration:none;font-weight:<?= !$selected_folder ? '600' : '400' ?>;">
                <i class="fas fa-globe"></i> All Documents
                <span style="margin-left:auto;background:var(--gray-200);padding:2px 8px;border-radius:10px;font-size:0.75rem;"><?= $stats['total'] ?></span>
            </a>
            <?php foreach ($folders as $folder): 
                $folder_count = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE folder_id = ?", [$folder['id']])['c'];
            ?>
            <a href="?folder=<?= $folder['id'] ?>" style="display:flex;align-items:center;gap:10px;padding:12px;border-radius:8px;color:<?= $selected_folder == $folder['id'] ? 'white' : 'var(--gray-600)' ?>;background:<?= $selected_folder == $folder['id'] ? $folder['color'] : 'transparent' ?>;text-decoration:none;font-weight:<?= $selected_folder == $folder['id'] ? '600' : '400' ?>;">
                <i class="fas <?= $folder['icon'] ?? 'fa-folder' ?>"></i> <?= htmlspecialchars($folder['name']) ?>
                <span style="margin-left:auto;background:<?= $selected_folder == $folder['id'] ? 'rgba(255,255,255,0.3)' : 'var(--gray-200)' ?>;padding:2px 8px;border-radius:10px;font-size:0.75rem;"><?= $folder_count ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="admin-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Folder</th>
                    <th>Version</th>
                    <th>Downloads</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div style="width:40px;height:40px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:8px;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-file-alt" style="color:white;"></i>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars(substr($doc['title'], 0, 40)) ?><?= strlen($doc['title']) > 40 ? '...' : '' ?></strong>
                                <div style="font-size:0.8rem;color:var(--gray-600);">
                                    <?= htmlspecialchars($doc['author_name'] ?? 'Unknown') ?> | <?= $doc['year'] ?? 'N/A' ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if ($doc['folder_name']): ?>
                        <span style="background:var(--primary-light);color:var(--primary);padding:4px 10px;border-radius:12px;font-size:0.8rem;">
                            <i class="fas fa-folder"></i> <?= htmlspecialchars($doc['folder_name']) ?>
                        </span>
                        <?php else: ?>
                        <span style="color:var(--gray-400);">Uncategorized</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-info">v<?= $doc['version'] ?? 1 ?></span>
                    </td>
                    <td>
                        <span style="color:var(--gray-600);"><i class="fas fa-download"></i> <?= $doc['download_count'] ?? 0 ?></span>
                    </td>
                    <td>
                        <?php
                        $status_config = [
                            'draft' => ['color' => 'secondary', 'label' => 'Draft'],
                            'pending_review' => ['color' => 'warning', 'label' => 'Pending'],
                            'published' => ['color' => 'success', 'label' => 'Published'],
                            'archived' => ['color' => 'dark', 'label' => 'Archived']
                        ];
                        $cfg = $status_config[$doc['status']] ?? $status_config['draft'];
                        ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                            <select name="status" onchange="this.form.submit()" style="padding:5px;border-radius:4px;font-size:0.75rem;border:1px solid var(--gray-200);">
                                <?php foreach ($status_config as $key => $val): ?>
                                <option value="<?= $key ?>" <?= $doc['status'] === $key ? 'selected' : '' ?>><?= $val['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td>
                        <div style="display:flex;gap:5px;">
                            <?php if ($doc['file_path']): ?>
                            <a href="../<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm" style="background:#dcfce7;color:#16a34a;" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button onclick="openVersionModal(<?= $doc['id'] ?>, '<?= htmlspecialchars(addslashes($doc['title'])) ?>')" class="btn btn-sm btn-dark" title="Upload New Version">
                                <i class="fas fa-upload"></i>
                            </button>
                            <?php endif; ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this document?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                                <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($documents)): ?>
                <tr><td colspan="6" style="text-align:center;padding:40px;color:#9ca3af;">
                    <i class="fas fa-folder-open" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                    No documents in this folder. <a href="#" onclick="openModal('addModal');return false;">Upload the first one</a>
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Document Modal -->
<div id="addModal" class="modal">
    <div class="modal-content" style="max-width:700px;">
        <div class="modal-header">
            <h3><i class="fas fa-upload"></i> Upload Document</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label><i class="fas fa-heading"></i> Title *</label>
                <input type="text" name="title" required placeholder="Document title">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Folder</label>
                    <select name="folder_id">
                        <option value="">-- Select Folder --</option>
                        <?php foreach ($folders as $folder): ?>
                        <option value="<?= $folder['id'] ?>"><?= htmlspecialchars($folder['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Document Type</label>
                    <select name="collection_type">
                        <option value="thesis">Thesis/Dissertation</option>
                        <option value="journal">Journal Article</option>
                        <option value="ebook">E-Book</option>
                        <option value="report">Report</option>
                        <option value="policy">Policy</option>
                        <option value="form">Form</option>
                        <option value="multimedia">Multimedia</option>
                        <option value="archive">Archive</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Author</label>
                    <input type="text" name="author_name" placeholder="Author name">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Year</label>
                    <input type="number" name="year" min="1900" max="2030" placeholder="Year">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" rows="2" placeholder="Brief description"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-bookmark"></i> Subject</label>
                    <input type="text" name="subject" placeholder="Subject area">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-language"></i> Language</label>
                    <select name="language">
                        <option value="English">English</option>
                        <option value="Amharic">Amharic</option>
                        <option value="Oromiffa">Oromiffa</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tags"></i> Keywords</label>
                <input type="text" name="keywords" placeholder="keyword1, keyword2, keyword3">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Access Type</label>
                    <select name="access_type">
                        <option value="open">Open Access</option>
                        <option value="restricted">Restricted (Login Required)</option>
                        <option value="licensed">Licensed</option>
                        <option value="embargo">Embargo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-toggle-on"></i> Status</label>
                    <select name="status">
                        <option value="draft">Draft</option>
                        <option value="pending_review">Pending Review</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-file-pdf"></i> Document File *</label>
                <input type="file" name="document" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.epub,.zip" required style="padding:10px;border:2px dashed #e5e7eb;border-radius:8px;width:100%;">
                <small style="color:var(--gray-600);margin-top:5px;display:block;">PDF, Word, Excel, PowerPoint, Images, EPUB, ZIP (Max 100MB)</small>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-upload"></i> Upload Document</button>
        </form>
    </div>
</div>

<!-- Add Folder Modal -->
<div id="addFolderModal" class="modal">
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header">
            <h3><i class="fas fa-folder-plus"></i> Create New Folder</h3>
            <button onclick="closeModal('addFolderModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_folder">
            
            <div class="form-group">
                <label><i class="fas fa-folder"></i> Folder Name *</label>
                <input type="text" name="name" required placeholder="Enter folder name">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-folder-tree"></i> Parent Folder (Optional)</label>
                <select name="parent_id">
                    <option value="">-- None (Root Level) --</option>
                    <?php foreach ($folders as $folder): ?>
                    <option value="<?= $folder['id'] ?>"><?= htmlspecialchars($folder['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-palette"></i> Color</label>
                <div style="display:flex;gap:10px;">
                    <?php foreach (['#dc2626', '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#6b7280'] as $color): ?>
                    <label style="cursor:pointer;">
                        <input type="radio" name="color" value="<?= $color ?>" style="display:none;">
                        <span style="display:block;width:32px;height:32px;border-radius:50%;background:<?= $color ?>;border:3px solid transparent;transition:all 0.2s;"></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-info-circle"></i> Description</label>
                <textarea name="description" rows="2" placeholder="Folder description"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-check"></i> Create Folder</button>
        </form>
    </div>
</div>

<!-- Upload Version Modal -->
<div id="versionModal" class="modal">
    <div class="modal-content" style="max-width:500px;">
        <div class="modal-header">
            <h3><i class="fas fa-upload"></i> Upload New Version</h3>
            <button onclick="closeModal('versionModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload_version">
            <input type="hidden" name="document_id" id="version_doc_id">
            
            <div class="form-group">
                <label>Document: <strong id="version_doc_title"></strong></label>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-file-pdf"></i> New File *</label>
                <input type="file" name="new_version" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.epub" required style="padding:10px;border:2px dashed #e5e7eb;border-radius:8px;width:100%;">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-comment"></i> Changes / Notes</label>
                <textarea name="changes" rows="3" placeholder="Describe what changed in this version"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-upload"></i> Upload Version</button>
        </form>
    </div>
</div>

<script>
function openVersionModal(docId, docTitle) {
    document.getElementById('version_doc_id').value = docId;
    document.getElementById('version_doc_title').textContent = docTitle;
    openModal('versionModal');
}
</script>

<?php require_once 'template_end.php'; ?>
