<?php
require_once '../core/init.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: ../index.php');
    exit;
}


$admins = $conn->query("SELECT id, username, is_suspended, date_added FROM users WHERE role = 'admin' ORDER BY date_added DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
</head>
<body class="bg-gray-100">


    <div class="bg-black text-white p-4 text-xl font-bold">
        <a href="../index.php">Brew and Bloom</a> - Superadmin Panel
    </div>

    <div class="container mx-auto p-8">

        <div class="bg-white p-6 rounded-lg shadow-lg mb-8">
            <h2 class="text-2xl font-bold mb-4">Create New Admin Account</h2>
            <form id="create-admin-form" class="space-y-4">
                <input type="hidden" name="action" value="create_admin">
                <div>
                    <label for="admin-username" class="block mb-1">Username</label>
                    <input type="text" id="admin-username" name="username" placeholder="e.g., cashier_jane" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <div>
                    <label for="admin-password" class="block mb-1">Password</label>
                    <input type="password" id="admin-password" name="password" placeholder="Choose a secure password" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <button type="submit" class="w-full bg-black text-white py-2 rounded-lg hover:bg-pink-700 transition-colors">Create Admin</button>
            </form>
        </div>


        <div class="bg-white p-6 rounded-lg shadow-lg">
             <h2 class="text-2xl font-bold mb-4">Existing Admin Accounts</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="p-3 text-left">Username</th>
                            <th class="p-3 text-left">Status</th>
                            <th class="p-3 text-left">Date Added</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($admin = $admins->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3"><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td class="p-3">
                                <?php if ($admin['is_suspended']): ?>
                                    <span class="text-red-500 font-bold">Suspended</span>
                                <?php else: ?>
                                    <span class="text-green-500 font-bold">Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3"><?php echo date('F j, Y, g:i a', strtotime($admin['date_added'])); ?></td>
                            <td class="p-3 text-center">
                                <button onclick="toggleSuspend(<?php echo $admin['id']; ?>, <?php echo $admin['is_suspended'] ? 'true' : 'false'; ?>)" 
                                        class="px-4 py-2 rounded-lg text-white font-semibold <?php echo $admin['is_suspended'] ? 'bg-green-500 hover:bg-green-600' : 'bg-red-500 hover:bg-red-600'; ?>">
                                    <?php echo $admin['is_suspended'] ? 'Activate' : 'Suspend'; ?>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script>

document.getElementById('create-admin-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const response = await fetch('../handlers/ajax_handler.php', { method: 'POST', body: formData });
    const result = await response.json();

    if (result.status === 'success') {
        await swal("Success", result.message, "success");
        location.reload();
    } else {
        swal("Error", result.message, "error");
    }
});


async function toggleSuspend(adminId, isSuspended) {
    const action = isSuspended ? 'activate_admin' : 'suspend_admin';
    const confirmationText = isSuspended ? "Are you sure you want to activate this user?" : "Are you sure you want to suspend this user?";
    
    const willToggle = await swal({
        title: "Confirm Action",
        text: confirmationText,
        icon: "warning",
        buttons: true,
        dangerMode: !isSuspended,
    });

    if (willToggle) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('admin_id', adminId);

        const response = await fetch('../handlers/ajax_handler.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.status === 'success') {
            location.reload();
        } else {
            swal("Error", result.message, "error");
        }
    }
}
</script>
</body>
</html>