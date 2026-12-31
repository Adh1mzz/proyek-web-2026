<?php
// Kunci peringatan berubah jika rekap berubah, sehingga peringatan baru muncul lagi.
function kunciPeringatan(array $r): string
{
    return $r['mahasiswa_id'] . ':' . $r['total_hadir'] . '/' . $r['total_pertemuan'];
}

function peringatanBelumDibaca(array $rekap): array
{
    $dibaca = $_SESSION['warning_dibaca'] ?? [];
    return array_values(array_filter($rekap, static function (array $r) use ($dibaca): bool {
        return $r['persentase'] < 75 && !in_array(kunciPeringatan($r), $dibaca, true);
    }));
}
