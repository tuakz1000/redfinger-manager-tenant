<?php
/**
 * Master API Client (phía tenant).
 * MỌI lời gọi đều đi kèm LICENSE KEY do master phát (Bearer LIC-xxx).
 * License hết hạn = mọi thao tác với master bị từ chối.
 */
require_once __DIR__ . '/../config.php';

class MasterClient {

    /**
     * Gọi master API. Xác thực chỉ bằng LICENSE KEY trong header.
     * @param string $action vd 'devices.list'
     * @param array $data body (POST) hoặc query (GET)
     * @param string $method GET|POST
     * @return array decoded JSON
     */
    public static function call($action, $data = [], $method = 'GET') {
        $method = strtoupper($method);
        $base = rtrim(MASTER_API_URL, '/');
        $path = '/api/tenant/v1/index.php';

        $url = $base . $path . '?action=' . urlencode($action);
        if ($method === 'GET' && !empty($data)) {
            $url .= '&' . http_build_query($data);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . MASTER_LICENSE_KEY,
            'Content-Type: application/json',
            'X-Requested-With: xmlhttprequest',
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Gỡ BOM UTF-8 nếu master lỡ xuất ra đầu response (làm json_decode trả null)
        if (is_string($response) && strncmp($response, "\xEF\xBB\xBF", 3) === 0) {
            $response = substr($response, 3);
        }

        if ($error) {
            return ['success' => false, 'error' => 'Lỗi kết nối master: ' . $error];
        }

        $decoded = json_decode($response, true);
        if ($decoded === null) {
            return ['success' => false, 'error' => 'Master trả về dữ liệu không hợp lệ (HTTP ' . $httpCode . ')'];
        }

        // Chuẩn hóa error về dạng {success:false, error:"..."} giống JSON cũ để JS không phải sửa
        if (!($decoded['success'] ?? false) && isset($decoded['error']) && is_array($decoded['error'])) {
            $decoded['error'] = $decoded['error']['msg'] ?? 'Lỗi không xác định từ master';
        }

        return $decoded;
    }
}
