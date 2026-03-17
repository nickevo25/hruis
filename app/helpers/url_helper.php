<?php
// Build full site URL
function url($path = '') {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

// Build full asset URL
function asset($path = '') {
    return rtrim(ASSET_URL, '/') . '/' . ltrim($path, '/');
}

// Build full path to a local file
function path($relative = '') {
    return rtrim(BASE_PATH, '/') . '/' . ltrim($relative, '/');
}

function form_asset($path = '') {
    return rtrim(FORM_URL, '/') . '/' . ltrim($path, '/');
}

function view_url($file) {
    return rtrim(VIEW_URL, '/') . '/' . ltrim($file, '/');
}

function includes_path($file) {
    return rtrim(BASE_PATH . '/app/includes', '/') . '/' . ltrim($file, '/');
}

function controller_url($file) {
    return rtrim(BASE_URL, '/') . '/app/controllers/' . ltrim($file, '/');
}

function approved_leave_path($file = '') {
    return rtrim(APPROVED_LEAVE_PATH, '/') . '/' . ltrim($file, '/');
}

function approved_noa_path($file = '') {
    return rtrim(APPROVED_NOA_PATH, '/') . '/' . ltrim($file, '/');
}

function approved_leave_url($file = '') {
    return rtrim(APPROVED_LEAVE_URL, '/') . '/' . ltrim($file, '/');
}

function approved_noa_url($file = '') {
    return rtrim(APPROVED_NOA_URL, '/') . '/' . ltrim($file, '/');
}


function fetchPaginatedData($conn, $table, $columns, $searchTerm = '', $searchColumns = [], $page = 1, $limit = 10) {
    $response = [
        'data' => [],
        'totalPages' => 0,
        'totalRecords' => 0,
        'error' => null
    ];

    try {
        $offset = ($page - 1) * $limit;

        $whereClauses = [];
        $params = [];
        $paramTypes = '';

        // Search filter
        if (!empty($searchTerm) && !empty($searchColumns)) {
            $likeParts = [];
            foreach ($searchColumns as $col) {
                $likeParts[] = "$col LIKE ?";
                $params[] = "%$searchTerm%";
                $paramTypes .= 's';
            }
            $whereClauses[] = '(' . implode(' OR ', $likeParts) . ')';
        }

        $whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

        // Get total count
        $countSQL = "SELECT COUNT(*) as total FROM $table $whereSQL";
        $stmtCount = $conn->prepare($countSQL);
        if (!$stmtCount) {
            throw new Exception("Count query prepare failed: " . $conn->error);
        }
        if (!empty($paramTypes)) {
            $stmtCount->bind_param($paramTypes, ...$params);
        }
        if (!$stmtCount->execute()) {
            throw new Exception("Count query execution failed: " . $stmtCount->error);
        }
        $totalRecords = $stmtCount->get_result()->fetch_assoc()['total'] ?? 0;
        $totalPages = ceil($totalRecords / $limit);

        // Fetch data
        $dataSQL = "SELECT $columns FROM $table $whereSQL LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $paramTypes .= 'ii';

        $stmtData = $conn->prepare($dataSQL);
        if (!$stmtData) {
            throw new Exception("Data query prepare failed: " . $conn->error);
        }
        $stmtData->bind_param($paramTypes, ...$params);
        if (!$stmtData->execute()) {
            throw new Exception("Data query execution failed: " . $stmtData->error);
        }
        $result = $stmtData->get_result();

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        $response['data'] = $rows;
        $response['totalPages'] = $totalPages;
        $response['totalRecords'] = $totalRecords;
    } catch (Exception $e) {
        $response['error'] = $e->getMessage();
    }

    return $response;
}


function fetchData($conn, $baseQuery, $searchTerm = '', $searchColumns = [], $page = 1, $limit = 10, $orderBy = '')
{
    $response = [
        'data' => [],
        'totalPages' => 0,
        'totalRecords' => 0,
        'error' => null
    ];

    try {
        $offset = ($page - 1) * $limit;

        $whereClauses = [];
        $params = [];
        $paramTypes = '';

        // Search filter
        if (!empty($searchTerm) && !empty($searchColumns)) {
            $likeParts = [];
            foreach ($searchColumns as $col) {
                $likeParts[] = "$col LIKE ?";
                $params[] = "%$searchTerm%";
                $paramTypes .= 's';
            }
            $whereClauses[] = '(' . implode(' OR ', $likeParts) . ')';
        }

        $whereSQL = !empty($whereClauses) ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

        // Get total count
        $countSQL = "SELECT COUNT(*) as total FROM ($baseQuery) AS sub $whereSQL";
        $stmtCount = $conn->prepare($countSQL);
        if (!$stmtCount) {
            throw new Exception("Count query prepare failed: " . $conn->error);
        }
        if (!empty($paramTypes)) {
            $stmtCount->bind_param($paramTypes, ...$params);
        }
        if (!$stmtCount->execute()) {
            throw new Exception("Count query execute failed: " . $stmtCount->error);
        }
        $totalRecords = $stmtCount->get_result()->fetch_assoc()['total'];
        $response['totalRecords'] = $totalRecords;
        $response['totalPages'] = ($limit > 0) ? ceil($totalRecords / $limit) : 0;

        // Build data query with optional ORDER BY
        $dataSQL = "SELECT * FROM ($baseQuery) AS sub $whereSQL";
        if (!empty($orderBy)) {
            $dataSQL .= " ORDER BY $orderBy";
        }
        $dataSQL .= " LIMIT ? OFFSET ?";

        // Bind params
        $paramsWithLimit = $params;
        $paramsWithLimit[] = $limit;
        $paramsWithLimit[] = $offset;
        $paramTypesWithLimit = $paramTypes . 'ii';

        $stmtData = $conn->prepare($dataSQL);
        if (!$stmtData) {
            throw new Exception("Data query prepare failed: " . $conn->error);
        }
        $stmtData->bind_param($paramTypesWithLimit, ...$paramsWithLimit);
        if (!$stmtData->execute()) {
            throw new Exception("Data query execute failed: " . $stmtData->error);
        }
        $result = $stmtData->get_result();

        while ($row = $result->fetch_assoc()) {
            $response['data'][] = $row;
        }

    } catch (Exception $e) {
        $response['error'] = $e->getMessage();
    }

    return $response;
}


function fetchSingleRow($conn, $query, $paramTypes = '', $params = []) {
    $data = null;

    if (!$conn) {
        error_log("Database connection is not valid.");
        return null;
    }

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return null;
    }

    if (!empty($paramTypes) && !empty($params)) {
        $stmt->bind_param($paramTypes, ...$params);
    }

    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
    }

    $stmt->close();
    return $data;
}

function fetchEmployeeProfile(mysqli $conn, string $query, string $paramTypes = '', array $params = []): ?array
{
    if (!$conn || $conn->connect_errno) {
        error_log("fetchEmployeeProfile: Invalid DB connection.");
        return null;
    }

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("fetchEmployeeProfile: Prepare failed – " . $conn->error);
        return null;
    }

    if ($paramTypes && $params) {
        $stmt->bind_param($paramTypes, ...$params);
    }

    if (!$stmt->execute()) {
        error_log("fetchEmployeeProfile: Execute failed – " . $stmt->error);
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;

    $stmt->close();
    return $row ?: null;
}


