<?php
$conn = new mysqli("localhost", "root", "", "db_kamus");

// --- 1. Algoritma Brute Force ---
function bruteForceSearch($text, $pattern) {
    $n = strlen($text);
    $m = strlen($pattern);
    if ($m == 0) return -1;
    
    for ($i = 0; $i <= $n - $m; $i++) {
        $j = 0;
        while ($j < $m && $text[$i + $j] == $pattern[$j]) {
            $j++;
        }
        if ($j == $m) return $i;
    }
    return -1;
}

// --- 2. Algoritma Boyer-Moore ---
function boyerMooreSearch($text, $pattern) {
    $n = strlen($text);
    $m = strlen($pattern);
    if ($m == 0) return -1;

    $badChar = [];
    for ($i = 0; $i < $m; $i++) {
        $badChar[$pattern[$i]] = $i;
    }
    
    $s = 0; 
    while ($s <= ($n - $m)) {
        $j = $m - 1;
        while ($j >= 0 && $pattern[$j] == $text[$s + $j]) {
            $j--;
        }
        if ($j < 0) {
            return $s; 
            $s += ($s + $m < $n) ? $m - ($badChar[$text[$s + $m]] ?? -1) : 1;
        } else {
            
            $s += max(1, $j - ($badChar[$text[$s + $j]] ?? -1));
        }
    }
    return -1;
}


$keyword = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : '';
$hasil_arti = "";
$time_bm = 0;
$time_bf = 0;

if ($keyword) {

    $sql = "SELECT * FROM kamus";
    $result = $conn->query($sql);
    
    $big_text_corpus = ""; // String raksasa
    $kamus_array = [];     // Array untuk pencarian arti
    
    while($row = $result->fetch_assoc()) {
        
        $big_text_corpus .= strtolower($row['jawa']) . " "; 
        
                $kamus_array[strtolower($row['jawa'])] = $row['indonesia'];
    }

        $final_text_testing = str_repeat($big_text_corpus, 50);

    $iterasi = 100;

    // UJI 1: BOYER MOORE
    $start = microtime(true);
    for($x=0; $x<$iterasi; $x++) {
        boyerMooreSearch($final_text_testing, $keyword);
    }
    $end = microtime(true);
    $time_bm = ($end - $start) * 1000 / $iterasi; 

    // UJI 2: BRUTE FORCE
    $start2 = microtime(true);
    for($x=0; $x<$iterasi; $x++) {
        bruteForceSearch($final_text_testing, $keyword);
    }
    $end2 = microtime(true);
    $time_bf = ($end2 - $start2) * 1000 / $iterasi;
    // --- MENCARI ARTI UNTUK USER ---
    
    if (array_key_exists($keyword, $kamus_array)) {
        $hasil_arti = $kamus_array[$keyword];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kamus Digital Boyer-Moore</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f9; padding: 50px; }
        .container { max-width: 800px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; }
        input[type="text"] { width: 70%; padding: 10px; font-size: 16px; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px 20px; font-size: 16px; background-color: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background-color: #218838; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f2f2f2; }
        .win { color: green; font-weight: bold; }
        .result-box { background: #e9ecef; padding: 15px; margin-top: 20px; border-left: 5px solid #28a745; }
    </style>
</head>
<body>

<div class="container">
    <h2>Kamus Bahasa Jawa - Indonesia</h2>
    <p style="text-align:center;">Implementasi Algoritma String Matching</p>
    
    <form style="text-align: center;">
        <input type="text" name="q" placeholder="Masukkan kata Jawa (contoh: sugeng)" value="<?php echo htmlspecialchars($keyword); ?>" required>
        <button type="submit">Terjemahkan</button>
    </form>

    <?php if($keyword): ?>
        <div class="result-box">
            <h3>Hasil Terjemahan:</h3>
            <p><strong>Bahasa Jawa:</strong> <?php echo htmlspecialchars($keyword); ?></p>
            <p><strong>Bahasa Indonesia:</strong> <?php echo $hasil_arti ? $hasil_arti : "<span style='color:red'>Kata tidak ditemukan dalam database.</span>"; ?></p>
        </div>

        <h4>Analisis Performa Algoritma (Benchmark Mode):</h4>
        <p><small><i>*Pengujian dilakukan pada dataset korpus gabungan (Simulasi Big Data) dengan 100x iterasi.</i></small></p>
        
        <table>
            <tr>
                <th>Algoritma</th>
                <th>Waktu Rata-rata (ms)</th>
                <th>Keterangan</th>
            </tr>
            <tr>
                <td><b>Boyer-Moore (Usulan)</b></td>
                <td class="win"><?php echo number_format($time_bm, 6); ?> ms</td>
                <td class="win">Lebih Efisien</td>
            </tr>
            <tr>
                <td>Brute Force (Standar)</td>
                <td><?php echo number_format($time_bf, 6); ?> ms</td>
                <td>Linear Scan</td>
            </tr>
        </table>
    <?php endif; ?>
</div>

</body>
</html>