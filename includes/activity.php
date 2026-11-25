
<?php

if (!function_exists('catatAktivitas')) {
    function catatAktivitas($conn, $aktivitas, $detail = null, $idUser = null)
    {
        if ($idUser === null && isset($_SESSION['id_user'])) {
            $idUser = (int) $_SESSION['id_user'];
        }

        $stmt = $conn->prepare(
            "INSERT INTO log_aktivitas (id_user, aktivitas, detail)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("iss", $idUser, $aktivitas, $detail);
        $stmt->execute();
        $stmt->close();
    }
}
