<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);

$customer_id = $_SESSION['customer_id'];
$message = '';
$message_type = '';

Hewan::ensureSchema($db);

// Handle Add / Edit Pet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $upload = Hewan::handlePhotoUpload($_FILES['foto_hewan'] ?? null);
        if (!$upload['ok']) {
            $message = $upload['error'];
            $message_type = 'error';
        } else {
            $data = [
                'id_customer' => $customer_id,
                'nama_hewan' => sanitizeInput($_POST['nama_hewan']),
                'spesies' => $_POST['spesies'],
                'spesies_lainnya' => sanitizeInput($_POST['spesies_lainnya'] ?? ''),
                'ras' => sanitizeInput($_POST['ras'] ?? ''),
                'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                'catatan_alergi' => sanitizeInput($_POST['catatan_alergi'] ?? ''),
                'catatan_kebiasaan' => sanitizeInput($_POST['catatan_kebiasaan'] ?? ''),
                'foto_hewan' => $upload['path']
            ];

            if ($hewanModel->create($data)) {
                $message = 'Profil anabul berhasil ditambahkan ke akun Anda!';
                $message_type = 'success';
            } else {
                $message = 'Gagal menyimpan profil anabul.';
                $message_type = 'error';
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id_hewan'];
        // Verifikasi pemilik hewan
        $pet = $hewanModel->readOne($id);
        if ($pet && (int)$pet['id_customer'] === (int)$customer_id) {
            $oldPhoto = $pet['foto_hewan'] ?? null;
            $newPhoto = $oldPhoto;
            $uploadOk = true;

            if (!empty($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1') {
                Hewan::deletePhotoFile($oldPhoto);
                $newPhoto = null;
                $oldPhoto = null;
            }

            if (!empty($_FILES['foto_hewan']['name'])) {
                $upload = Hewan::handlePhotoUpload($_FILES['foto_hewan'], $oldPhoto);
                if (!$upload['ok']) {
                    $message = $upload['error'];
                    $message_type = 'error';
                    $uploadOk = false;
                } else {
                    $newPhoto = $upload['path'];
                }
            }

            if ($uploadOk) {
                $data = [
                    'nama_hewan' => sanitizeInput($_POST['nama_hewan']),
                    'spesies' => $_POST['spesies'],
                    'spesies_lainnya' => sanitizeInput($_POST['spesies_lainnya'] ?? ''),
                    'ras' => sanitizeInput($_POST['ras'] ?? ''),
                    'tanggal_lahir' => !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null,
                    'berat_badan' => !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : null,
                    'catatan_alergi' => sanitizeInput($_POST['catatan_alergi'] ?? ''),
                    'catatan_kebiasaan' => sanitizeInput($_POST['catatan_kebiasaan'] ?? ''),
                    'foto_hewan' => $newPhoto
                ];
                $hewanModel->update($id, $data);
                $message = 'Data anabul berhasil diperbarui!';
                $message_type = 'success';
            }
        }
    }
}

$my_pets = $customerModel->getPets($customer_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Anabul Saya - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <div class="portal-menu">
            <a href="index.php" class="portal-link">Beranda</a>
            <a href="my_pets.php" class="portal-link active">Anabul Saya</a>
            <a href="track.php" class="portal-link">Live Tracking</a>
            <a href="booking.php" class="portal-link">Booking Online</a>
            <a href="pembayaran.php" class="portal-link">Pembayaran</a>
            <a href="riwayat.php" class="portal-link">Riwayat Struk</a>
            <a href="profil.php" class="portal-link">Profil</a>
            <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
        </div>
    </nav>

    <div class="portal-container">
        <div class="portal-page-header">
            <div>
                <h2>Profil Anabul Peliharaan</h2>
                <p>Kelola data alergi, kebiasaan, dan fisik anabul agar perawatan optimal.</p>
            </div>
            <button class="portal-btn" onclick="openAddModal()">+ Tambah Anabul</button>
        </div>

        <?php if ($message): ?>
            <div class="portal-alert <?php echo ($message_type === 'success') ? 'portal-alert-success' : 'portal-alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 20px;">
            <?php foreach ($my_pets as $pet):
                $petPhotoUrl = Hewan::getPhotoUrl($pet, '../');
            ?>
            <div class="portal-card" style="margin-bottom: 0; padding: 22px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <img src="<?php echo htmlspecialchars($petPhotoUrl); ?>" alt="<?php echo htmlspecialchars($pet['nama_hewan']); ?>" onclick="openPhotoLightbox('<?php echo htmlspecialchars(addslashes($petPhotoUrl)); ?>', '<?php echo htmlspecialchars(addslashes($pet['nama_hewan'])); ?>')" title="Klik untuk perbesar foto" style="width: 56px; height: 56px; min-width: 56px; border-radius: 14px; object-fit: cover; flex-shrink: 0; border: 2px solid #e2e8f0; cursor: pointer;">
                        <div style="min-width: 0;">
                            <h3 style="margin: 0 0 2px; font-size: 1.15rem; font-weight: 800; color: var(--portal-ink); line-height: 1.25;">
                                <?php echo htmlspecialchars($pet['nama_hewan']); ?>
                            </h3>
                            <small style="color: var(--portal-muted); display: block;">
                                <?php echo htmlspecialchars($pet['spesies']); ?> • <?php echo htmlspecialchars($pet['ras'] ?? 'Mix Breed'); ?>
                            </small>
                        </div>
                    </div>
                    <button class="portal-btn portal-btn-secondary" style="padding: 6px 12px; font-size: 0.8rem; flex-shrink: 0;" onclick='openEditModal(<?php echo json_encode($pet); ?>)'>
                        Edit
                    </button>
                </div>

                <div style="font-size: 0.9rem; color: #334155; line-height: 1.6;">
                    <div><svg style="width:14px;height:14px;stroke:var(--portal-primary);stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><path d="M12 3v18"></path><path d="M5 8h14"></path><path d="M3 14h6l-3-6-3 6Z"></path><path d="M15 14h6l-3-6-3 6Z"></path></svg><strong>Berat Badan:</strong> <?php echo $pet['berat_badan'] ? $pet['berat_badan'] . ' kg' : 'Belum diisi'; ?></div>
                    <div><svg style="width:14px;height:14px;stroke:var(--portal-primary);stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg><strong>Tanggal Lahir:</strong> <?php echo $pet['tanggal_lahir'] ? formatTanggal($pet['tanggal_lahir']) : 'Belum diisi'; ?></div>
                    
                    <?php if (!empty($pet['catatan_alergi'])): ?>
                    <div class="portal-allergy-box">
                        <svg style="width:14px;height:14px;stroke:currentColor;stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>Rekam Alergi: <?php echo htmlspecialchars($pet['catatan_alergi']); ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($pet['catatan_kebiasaan'])): ?>
                    <div class="portal-info-box">
                        <svg style="width:14px;height:14px;stroke:currentColor;stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>Karakter: <?php echo htmlspecialchars($pet['catatan_kebiasaan']); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 16px; border-top: 1px solid #f1f5f9; padding-top: 14px; display: flex; gap: 10px;">
                    <a href="booking.php?pet_id=<?php echo $pet['id_hewan']; ?>" class="portal-btn" style="flex: 1; font-size: 0.88rem; padding: 9px 14px;">
                        Booking Kamar
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal Form Tambah / Edit Pet -->
    <div id="petModal" class="portal-modal">
        <div class="portal-modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 id="modalTitle" style="margin: 0; font-weight: 800; color: var(--portal-ink);">Tambah Anabul Baru</h3>
                <button type="button" onclick="closeModal()" style="background: none; border: none; font-size: 22px; color: var(--portal-muted); cursor: pointer;">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_hewan" id="id_hewan" value="">

                <div class="portal-form-group" style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 14px; margin-bottom: 16px;">
                    <label class="portal-label" for="foto_hewan" style="margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                        <svg style="width: 15px; height: 15px; stroke: var(--portal-primary); stroke-width: 1.9; fill: none;" viewBox="0 0 24 24"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path><circle cx="12" cy="13" r="3"></circle></svg>
                        Foto Anabul (Opsional)
                    </label>
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <img id="fotoPreviewImg" src="../assets/img/pet-cat-cozy.jpg" alt="Preview Foto" style="width: 68px; height: 68px; border-radius: 14px; object-fit: cover; border: 2px solid #e2e8f0; background: #fff; flex-shrink: 0;">
                        <div style="flex: 1; min-width: 180px;">
                            <input type="file" id="foto_hewan" name="foto_hewan" accept="image/jpeg,image/png,image/webp" onchange="previewPetPhoto(this)" style="width: 100%; font-size: 0.85rem; padding: 8px 10px; background: #fff;">
                            <div style="font-size: 0.76rem; color: var(--portal-muted); margin-top: 4px;">Format JPG, PNG, atau WEBP. Maksimal 3 MB.</div>
                            <label id="hapusFotoWrap" style="display: none; align-items: center; gap: 6px; margin-top: 8px; font-size: 0.8rem; color: #b91c1c; cursor: pointer; font-weight: 600;">
                                <input type="checkbox" id="hapus_foto" name="hapus_foto" value="1" style="width: auto; margin: 0;">
                                Hapus foto kustom (kembali ke foto default)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="portal-form-row">
                    <div>
                        <label class="portal-label">Nama Hewan</label>
                        <input type="text" id="nama_hewan" name="nama_hewan" required placeholder="Nama anabul">
                    </div>
                    <div>
                        <label class="portal-label">Spesies</label>
                        <select id="spesies" name="spesies" onchange="toggleCustomSpecies()">
                            <option value="Kucing">Kucing</option>
                            <option value="Anjing">Anjing</option>
                            <option value="Kelinci">Kelinci</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="portal-form-group" id="spesiesLainnyaWrap" style="display: none;">
                    <label class="portal-label" for="spesies_lainnya">Sebutkan Spesies Hewan</label>
                    <input type="text" id="spesies_lainnya" name="spesies_lainnya" placeholder="Contoh: Hamster, Sugar Glider, Burung, Kura-kura...">
                </div>

                <div class="portal-form-row">
                    <div>
                        <label class="portal-label">Ras</label>
                        <input type="text" id="ras" name="ras" placeholder="Persia, Poodle...">
                    </div>
                    <div>
                        <label class="portal-label">Berat Badan (kg)</label>
                        <input type="number" step="0.1" id="berat_badan" name="berat_badan" placeholder="4.2">
                    </div>
                </div>

                <div class="portal-form-group">
                    <label class="portal-label">Tanggal Lahir / Umur Perkiraan</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir">
                </div>

                <div class="portal-form-group">
                    <label class="portal-label portal-label-danger">Catatan Alergi / Makanan Pantangan</label>
                    <input type="text" id="catatan_alergi" name="catatan_alergi" placeholder="Contoh: Alergi ayam, sensitif shampo wangi">
                </div>

                <div class="portal-form-group" style="margin-bottom: 20px;">
                    <label class="portal-label">Kebiasaan Khusus / Karakter</label>
                    <textarea id="catatan_kebiasaan" name="catatan_kebiasaan" rows="2" placeholder="Suka dielus dagu, agak penakut..."></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="portal-btn portal-btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="portal-btn">Simpan Anabul</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lightbox Foto Anabul -->
    <div id="photoLightbox" class="portal-modal" onclick="if(event.target===this) closePhotoLightbox()">
        <div class="portal-modal-content" style="max-width: 480px; padding: 18px; text-align: center;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h4 id="lightboxTitle" style="margin: 0; font-weight: 800; color: var(--portal-ink);">Foto Anabul</h4>
                <button type="button" onclick="closePhotoLightbox()" style="background: none; border: none; font-size: 22px; color: var(--portal-muted); cursor: pointer;">&times;</button>
            </div>
            <img id="lightboxImg" src="" alt="Foto Anabul" style="width: 100%; max-height: 70vh; object-fit: contain; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc;">
        </div>
    </div>

    <script>
        const presetSpecies = ['Kucing', 'Anjing', 'Kelinci'];

        function getDefaultPetPhoto(spesies) {
            return (spesies === 'Kucing') ? '../assets/img/pet-cat-cozy.jpg' : '../assets/img/pet-dog-comfort.jpg';
        }

        function previewPetPhoto(input) {
            const img = document.getElementById('fotoPreviewImg');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
                const hapusCb = document.getElementById('hapus_foto');
                if (hapusCb) hapusCb.checked = false;
            }
        }

        function openPhotoLightbox(url, name) {
            document.getElementById('lightboxImg').src = url;
            document.getElementById('lightboxTitle').innerText = 'Foto ' + name;
            document.getElementById('photoLightbox').style.display = 'flex';
        }

        function closePhotoLightbox() {
            document.getElementById('photoLightbox').style.display = 'none';
        }

        function toggleCustomSpecies(focusInput = true) {
            const sel = document.getElementById('spesies');
            const wrap = document.getElementById('spesiesLainnyaWrap');
            const input = document.getElementById('spesies_lainnya');
            if (!sel || !wrap || !input) return;

            if (sel.value === 'Lainnya') {
                wrap.style.display = 'block';
                input.required = true;
                if (focusInput) input.focus();
            } else {
                wrap.style.display = 'none';
                input.required = false;
                input.value = '';
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Tambah Anabul Baru';
            document.getElementById('formAction').value = 'create';
            document.getElementById('id_hewan').value = '';
            document.getElementById('nama_hewan').value = '';
            document.getElementById('spesies').value = 'Kucing';
            document.getElementById('spesies_lainnya').value = '';
            toggleCustomSpecies(false);
            document.getElementById('ras').value = '';
            document.getElementById('berat_badan').value = '';
            document.getElementById('tanggal_lahir').value = '';
            document.getElementById('catatan_alergi').value = '';
            document.getElementById('catatan_kebiasaan').value = '';
            document.getElementById('foto_hewan').value = '';
            document.getElementById('fotoPreviewImg').src = getDefaultPetPhoto('Kucing');
            document.getElementById('hapusFotoWrap').style.display = 'none';
            document.getElementById('hapus_foto').checked = false;
            document.getElementById('petModal').style.display = 'flex';
        }

        function openEditModal(pet) {
            document.getElementById('modalTitle').innerText = 'Edit Profil ' + pet.nama_hewan;
            document.getElementById('formAction').value = 'update';
            document.getElementById('id_hewan').value = pet.id_hewan;
            document.getElementById('nama_hewan').value = pet.nama_hewan;
            if (presetSpecies.includes(pet.spesies)) {
                document.getElementById('spesies').value = pet.spesies;
                document.getElementById('spesies_lainnya').value = '';
            } else {
                document.getElementById('spesies').value = 'Lainnya';
                document.getElementById('spesies_lainnya').value = (pet.spesies && pet.spesies !== 'Lainnya') ? pet.spesies : '';
            }
            toggleCustomSpecies(false);
            document.getElementById('ras').value = pet.ras || '';
            document.getElementById('berat_badan').value = pet.berat_badan || '';
            document.getElementById('tanggal_lahir').value = pet.tanggal_lahir || '';
            document.getElementById('catatan_alergi').value = pet.catatan_alergi || '';
            document.getElementById('catatan_kebiasaan').value = pet.catatan_kebiasaan || '';
            document.getElementById('foto_hewan').value = '';
            if (pet.foto_hewan) {
                document.getElementById('fotoPreviewImg').src = '../' + pet.foto_hewan;
                document.getElementById('hapusFotoWrap').style.display = 'inline-flex';
            } else {
                document.getElementById('fotoPreviewImg').src = getDefaultPetPhoto(pet.spesies);
                document.getElementById('hapusFotoWrap').style.display = 'none';
            }
            document.getElementById('hapus_foto').checked = false;
            document.getElementById('petModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('petModal').style.display = 'none';
        }
    </script>
</body>
</html>
