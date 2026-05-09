<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['pdfData']) && isset($data['filename'])) {
        $pdfData = $data['pdfData'];
        // Remove "data:application/pdf;base64," prefix
        $pdfData = substr($pdfData, strpos($pdfData, ',') + 1);
        $pdfData = base64_decode($pdfData);
        
        $dir = 'pdfs';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        
        // Ensure a unique filename to avoid caching/overwriting issues
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $data['filename']);
        $filepath = $dir . '/' . $filename;
        
        if(file_put_contents($filepath, $pdfData)) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'];
            // Generate full URL
            $url = $protocol . "://" . $host . dirname($_SERVER['PHP_SELF']) . "/" . $filepath;
            $url = str_replace('//pdfs', '/pdfs', $url); // quick fix for paths
            
            echo json_encode(['success' => true, 'url' => $url]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save file']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid data']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
}
?>
