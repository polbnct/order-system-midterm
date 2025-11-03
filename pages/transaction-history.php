<?php
require_once '../core/init.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}


$whereClause = '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

if ($startDate && $endDate) {
    $startDateTime = date('Y-m-d 00:00:00', strtotime($startDate));
    $endDateTime = date('Y-m-d 23:59:59', strtotime($endDate));
    $whereClause = "WHERE o.date_added BETWEEN '$startDateTime' AND '$endDateTime'";
}

$query = "SELECT o.id, o.total_amount, u.username as cashier, o.date_added 
          FROM orders o 
          JOIN users u ON o.cashier_id = u.id 
          $whereClause 
          ORDER BY o.date_added DESC";
$transactions = $conn->query($query);


$totalSum = 0;
if ($transactions->num_rows > 0) {

    $sumQuery = "SELECT SUM(o.total_amount) as total FROM orders o $whereClause";
    $sumResult = $conn->query($sumQuery);
    $totalSum = $sumResult->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Transaction History</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body class="bg-gray-100">
    <div class="bg-black text-white p-4 text-xl font-bold no-print">
        <a href="../index.php">Brew and Bloom</a> - Transaction History
    </div>
    
    <div class="container mx-auto p-8">
        <div class="bg-white p-6 rounded-lg shadow-lg">

            <div class="flex items-center space-x-4 mb-4 no-print">
                <form method="GET" class="flex items-center space-x-4">
                    <div>
                        <label>Start Date:</label>
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>" class="px-2 py-1 border rounded">
                    </div>
                    <div>
                        <label>End Date:</label>
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>" class="px-2 py-1 border rounded">
                    </div>
                    <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Filter</button>
                    <a href="transaction-history.php" class="bg-gray-500 text-white px-4 py-2 rounded">Clear</a>
                </form>

                <button onclick="window.print()" class="bg-green-500 text-white px-4 py-2 rounded">
                    Print Report
                </button>
            </div>
            
            <div class="print-header">
                <h1 class="text-3xl font-bold text-center">Transaction Report</h1>
                <?php if ($startDate && $endDate): ?>
                    <p class="text-center text-lg">From: <?php echo $startDate; ?> To: <?php echo $endDate; ?></p>
                <?php endif; ?>
            </div>



            <table class="min-w-full">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="p-3">Order ID</th>
                        <th class="p-3">Cashier</th>
                        <th class="p-3">Total Amount</th>
                        <th class="p-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 

                    if ($transactions->num_rows > 0) {
                        $transactions->data_seek(0);
                    }
                    while($row = $transactions->fetch_assoc()): 
                    ?>
                    <tr class="border-b">
                        <td class="p-3 text-center"><?php echo $row['id']; ?></td>
                        <td class="p-3 text-center"><?php echo htmlspecialchars($row['cashier']); ?></td>
                        <td class="p-3 text-center">₱<?php echo number_format($row['total_amount'], 2); ?></td>
                        <td class="p-3 text-center"><?php echo date('Y-m-d h:i A', strtotime($row['date_added'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot class="bg-gray-300 font-bold">
                    <tr>
                        <td colspan="2" class="p-3 text-right">Total Sum:</td>
                        <td class="p-3 text-center">₱<?php echo number_format($totalSum, 2); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</body>
</html>