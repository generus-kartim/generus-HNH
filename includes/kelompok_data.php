<?php

function kelompok_status_options() {
    return [
        'aktif' => 'Masih aktif',
        'pindah' => 'Pindah',
        'sambung' => 'Sambung'
    ];
}

function kelompok_pengajian_options() {
    return [
        'Pra PAUD',
        'PAUD NU Nurul',
        'PAUD Bu Bela',
        'Kelas 1 SD',
        'Kelas 2 SD',
        'Kelas 3 SD',
        'Kelas 4 SD',
        'Kelas 5 SD',
        'Kelas 6 SD',
        'Pra Remaja',
        'Remaja',
        'Pra Nikah'
    ];
}

function kelompok_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kelompok_valid_date($date) {
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    return checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
}

function kelompok_length($value) {
    $length = preg_match_all('/./us', $value, $matches);
    return $length === false ? PHP_INT_MAX : $length;
}

function kelompok_text($key, $maxLength, $required = false) {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('Format data formulir tidak valid.');
    }
    $value = trim($value);
    if (($required && $value === '') || kelompok_length($value) > $maxLength) {
        throw new InvalidArgumentException('Periksa kembali kolom ' . $key . '.');
    }
    return $value;
}

function kelompok_posted_form_values() {
    $read = function ($key) {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
    };
    $form = [
        'status_kk' => $read('status_kk'),
        'parent' => [
            'nama' => $read('nama_orang_tua'),
            'tanggal_lahir' => $read('tanggal_lahir_orang_tua'),
            'alamat' => $read('alamat_orang_tua'),
            'pekerjaan' => $read('pekerjaan_orang_tua'),
            'no_wa' => $read('no_wa_orang_tua'),
            'status' => $read('status_orang_tua')
        ],
        'children' => []
    ];
    $postedChildren = $_POST['anak'] ?? [];
    if (!is_array($postedChildren) || !isset($postedChildren['nama']) || !is_array($postedChildren['nama'])) {
        return $form;
    }
    foreach ($postedChildren['nama'] as $index => $name) {
        $child = [];
        foreach (['id', 'nama', 'tanggal_lahir', 'kelas_sekolah', 'kelas_pengajian', 'jenis_kelamin', 'status'] as $field) {
            $value = $postedChildren[$field][$index] ?? '';
            $child[$field] = is_string($value) ? trim($value) : '';
        }
        $form['children'][] = $child;
    }
    return $form;
}

function kelompok_parse_family_form() {
    $statuses = kelompok_status_options();
    $familyStatus = kelompok_text('status_kk', 20, true);
    $parentStatus = kelompok_text('status_orang_tua', 20, true);
    if (!isset($statuses[$familyStatus]) || !isset($statuses[$parentStatus])) {
        throw new InvalidArgumentException('Status KK atau orang tua tidak valid.');
    }

    $parent = [
        'nama' => kelompok_text('nama_orang_tua', 150, true),
        'tanggal_lahir' => kelompok_text('tanggal_lahir_orang_tua', 10),
        'alamat' => kelompok_text('alamat_orang_tua', 1000),
        'pekerjaan' => kelompok_text('pekerjaan_orang_tua', 150),
        'no_wa' => kelompok_text('no_wa_orang_tua', 30),
        'status' => $parentStatus
    ];
    if ($parent['tanggal_lahir'] !== '' && !kelompok_valid_date($parent['tanggal_lahir'])) {
        throw new InvalidArgumentException('Tanggal lahir orang tua tidak valid.');
    }
    $parent['tanggal_lahir'] = $parent['tanggal_lahir'] !== '' ? $parent['tanggal_lahir'] : null;
    $postedChildren = $_POST['anak'] ?? [];
    if (!is_array($postedChildren)) {
        throw new InvalidArgumentException('Format daftar anak tidak valid.');
    }
    $fields = ['id', 'nama', 'tanggal_lahir', 'kelas_sekolah', 'kelas_pengajian', 'jenis_kelamin', 'status'];
    foreach ($fields as $field) {
        if (!isset($postedChildren[$field]) || !is_array($postedChildren[$field])) {
            $postedChildren[$field] = [];
        }
    }
    $children = [];
    $indexes = array_keys($postedChildren['nama']);
    if (count($indexes) > 100) {
        throw new InvalidArgumentException('Maksimal 100 anak dapat dicatat dalam satu KK.');
    }
    $classes = kelompok_pengajian_options();
    $seenChildIds = [];
    foreach ($indexes as $index) {
        $values = [];
        foreach ($fields as $field) {
            $value = $postedChildren[$field][$index] ?? '';
            if (!is_string($value)) {
                throw new InvalidArgumentException('Format data anak tidak valid.');
            }
            $values[$field] = trim($value);
        }
        if ($values['id'] === '' && $values['nama'] === '' && $values['tanggal_lahir'] === ''
            && $values['kelas_sekolah'] === '' && $values['kelas_pengajian'] === ''
            && $values['jenis_kelamin'] === '') {
            continue;
        }
        if ($values['nama'] === '' || kelompok_length($values['nama']) > 150
            || !kelompok_valid_date($values['tanggal_lahir'])
            || $values['kelas_sekolah'] === '' || kelompok_length($values['kelas_sekolah']) > 100
            || !in_array($values['kelas_pengajian'], $classes, true)
            || !in_array($values['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)
            || !isset($statuses[$values['status']])) {
            throw new InvalidArgumentException('Lengkapi nama, tanggal lahir, kelas sekolah, kelas pengajian, jenis kelamin, dan status setiap anak.');
        }
        $childId = null;
        if ($values['id'] !== '') {
            $childId = filter_var($values['id'], FILTER_VALIDATE_INT);
            if (!$childId || $childId < 1 || isset($seenChildIds[$childId])) {
                throw new InvalidArgumentException('Identitas data anak tidak valid.');
            }
            $seenChildIds[$childId] = true;
        }
        $children[] = [
            'id' => $childId,
            'nama' => $values['nama'],
            'tanggal_lahir' => $values['tanggal_lahir'],
            'kelas_sekolah' => $values['kelas_sekolah'],
            'kelas_pengajian' => $values['kelas_pengajian'],
            'jenis_kelamin' => $values['jenis_kelamin'],
            'status' => $values['status']
        ];
    }

    return [
        'status_kk' => $familyStatus,
        'parent' => $parent,
        'children' => $children
    ];
}

function kelompok_save_family(PDO $pdo, $familyId, array $data) {
    $pdo->beginTransaction();
    try {
        if ($familyId === null) {
            $createFamily = $pdo->prepare('INSERT INTO kelompok_kk (status) VALUES (?)');
            $createFamily->execute([$data['status_kk']]);
            $familyId = (int)$pdo->lastInsertId();
        } else {
            $familyStmt = $pdo->prepare('SELECT id FROM kelompok_kk WHERE id = ? FOR UPDATE');
            $familyStmt->execute([$familyId]);
            if (!$familyStmt->fetchColumn()) {
                throw new InvalidArgumentException('Data KK tidak ditemukan.');
            }
        }

        $updateFamily = $pdo->prepare('UPDATE kelompok_kk SET status = ? WHERE id = ?');
        $updateFamily->execute([$data['status_kk'], $familyId]);

        $parentStmt = $pdo->prepare('SELECT id FROM kelompok_orang_tua WHERE kk_id = ?');
        $parentStmt->execute([$familyId]);
        $parentId = $parentStmt->fetchColumn();
        $parentData = $data['parent'];
        if ($parentId) {
            $saveParent = $pdo->prepare('
                UPDATE kelompok_orang_tua
                SET nama = ?, tanggal_lahir = ?, alamat = ?, pekerjaan = ?, no_wa = ?, status = ?
                WHERE kk_id = ?
            ');
            $saveParent->execute([
                $parentData['nama'], $parentData['tanggal_lahir'], $parentData['alamat'] ?: null,
                $parentData['pekerjaan'] ?: null, $parentData['no_wa'] ?: null,
                $parentData['status'], $familyId
            ]);
        } else {
            $saveParent = $pdo->prepare('
                INSERT INTO kelompok_orang_tua (kk_id, nama, tanggal_lahir, alamat, pekerjaan, no_wa, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $saveParent->execute([
                $familyId, $parentData['nama'], $parentData['tanggal_lahir'], $parentData['alamat'] ?: null,
                $parentData['pekerjaan'] ?: null, $parentData['no_wa'] ?: null, $parentData['status']
            ]);
        }

        $savedChildIds = [];
        foreach ($data['children'] as $child) {
            if ($child['id'] !== null) {
                $childStmt = $pdo->prepare('SELECT id FROM kelompok_anak WHERE id = ? AND kk_id = ?');
                $childStmt->execute([$child['id'], $familyId]);
                if (!$childStmt->fetchColumn()) {
                    throw new InvalidArgumentException('Data anak tidak cocok dengan KK ini.');
                }
                $saveChild = $pdo->prepare('
                    UPDATE kelompok_anak
                    SET nama = ?, tanggal_lahir = ?, kelas_sekolah = ?, kelas_pengajian = ?, jenis_kelamin = ?, status = ?
                    WHERE id = ? AND kk_id = ?
                ');
                $saveChild->execute([
                    $child['nama'], $child['tanggal_lahir'], $child['kelas_sekolah'],
                    $child['kelas_pengajian'], $child['jenis_kelamin'], $child['status'],
                    $child['id'], $familyId
                ]);
                $savedChildIds[] = (int)$child['id'];
            } else {
                $saveChild = $pdo->prepare('
                    INSERT INTO kelompok_anak (kk_id, nama, tanggal_lahir, kelas_sekolah, kelas_pengajian, jenis_kelamin, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $saveChild->execute([
                    $familyId, $child['nama'], $child['tanggal_lahir'], $child['kelas_sekolah'],
                    $child['kelas_pengajian'], $child['jenis_kelamin'], $child['status']
                ]);
                $savedChildIds[] = (int)$pdo->lastInsertId();
            }
        }

        if ($savedChildIds) {
            $placeholders = implode(',', array_fill(0, count($savedChildIds), '?'));
            $deleteChildren = $pdo->prepare("DELETE FROM kelompok_anak WHERE kk_id = ? AND id NOT IN ($placeholders)");
            $deleteChildren->execute(array_merge([$familyId], $savedChildIds));
        } else {
            $deleteChildren = $pdo->prepare('DELETE FROM kelompok_anak WHERE kk_id = ?');
            $deleteChildren->execute([$familyId]);
        }
        $pdo->commit();
        return (int)$familyId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function kelompok_require_parent(PDO $pdo) {
    if (empty($_SESSION['kelompok_account_id']) || empty($_SESSION['kelompok_kk_id'])) {
        header('Location: login_kelompok.php');
        exit();
    }
    $stmt = $pdo->prepare('
        SELECT a.id, a.kk_id, k.nomor_urut
        FROM akun_kelompok_orang_tua a
        JOIN kelompok_kk k ON k.id = a.kk_id
        WHERE a.id = ? AND a.kk_id = ? AND a.aktif = 1
        LIMIT 1
    ');
    $stmt->execute([$_SESSION['kelompok_account_id'], $_SESSION['kelompok_kk_id']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        session_unset();
        session_destroy();
        header('Location: login_kelompok.php');
        exit();
    }
    return $account;
}
