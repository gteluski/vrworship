<?php
session_start();
require_once __DIR__ . '/../config/auth.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha = $_POST['senha'] ?? '';

    // Verifica a senha do Administrador
    if (password_verify($senha, ADMIN_PASSWORD_HASH)) {
        $_SESSION['role'] = 'admin';
        header('Location: dashboard.php');
        exit;
    }

    // Verifica a senha do Grupo
    if (password_verify($senha, GROUP_PASSWORD_HASH)) {
        $_SESSION['role'] = 'grupo';
        header('Location: dashboard.php');
        exit;
    }

    $erro = 'Senha incorreta. Tente novamente.';
}

$simpleLayout = true;
$pageTitle = "Login - Ministério de Louvor";
include_once __DIR__ . '/../includes/header.php';
?>

<div style="position:relative;min-height:100vh;overflow:hidden;background:#c7bfb4;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px">
    <!-- Blobs de Gradiente Animados -->
    <div style="position:absolute;width:420px;height:420px;top:-8%;left:-14%;background:radial-gradient(circle at 35% 35%, rgba(246,244,241,0.9), rgba(204,219,205,0.55));filter:blur(30px);opacity:0.65;animation:lv-blob1 16s ease-in-out infinite;z-index:0"></div>
    <div style="position:absolute;width:380px;height:380px;bottom:-10%;right:-10%;background:radial-gradient(circle at 60% 40%, rgba(204,219,205,0.85), rgba(199,191,180,0.5));filter:blur(34px);opacity:0.6;animation:lv-blob2 19s ease-in-out infinite;z-index:0"></div>
    <div style="position:absolute;width:300px;height:300px;top:38%;left:58%;background:radial-gradient(circle at 45% 55%, rgba(246,244,241,0.7), rgba(204,219,205,0.4));filter:blur(28px);opacity:0.5;animation:lv-blob3 22s ease-in-out infinite;z-index:0"></div>

    <div style="position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:32px;width:100%">
        <!-- Logo do Ministério -->
        <div style="width:88px;height:88px;border-radius:20px;overflow:hidden;box-shadow:0 8px 24px rgba(29,48,40,0.25)">
            <img src="../assets/logo-cream.png" alt="Logo Ministério de Louvor" style="width:100%;height:100%;object-fit:cover" onerror="this.src='../assets/logo.png'" />
        </div>

        <!-- Form Card -->
        <form action="login.php" method="POST" style="width:100%;max-width:360px;background:#f6f4f1;border-radius:20px;padding:32px 28px;box-shadow:0 12px 32px rgba(29,48,40,0.28);display:flex;flex-direction:column;gap:18px">
            <div style="text-align:center;margin-bottom:4px">
                <div style="font-family:'Jost',sans-serif;font-size:21px;font-weight:700;color:#1d3028;letter-spacing:0.2px">Ministério de Louvor</div>
                <div style="font-size:12.5px;color:#4a5c50;margin-top:3px">Metodista Vitória Régia</div>
            </div>

            <div style="display:flex;flex-direction:column;gap:8px">
                <label style="font-size:12px;color:#4a5c50;font-weight:600">Senha de acesso</label>
                <input type="password" name="senha" placeholder="••••••••" required style="background:#ffffff;border:1px solid <?php echo !empty($erro) ? '#CA3328' : 'rgba(29,48,40,0.15)'; ?>;border-radius:10px;padding:14px 16px;color:#1d3028;font-size:16px;outline:none;letter-spacing:2px;width:100%;font-family:'Public Sans',sans-serif" />
                
                <!-- Exibição Dinâmica do Erro de Login -->
                <?php if (!empty($erro)): ?>
                    <div style="font-size:12px;color:#CA3328;padding-top:2px"><?php echo htmlspecialchars($erro); ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" style="background:#1d3028;color:#f6f4f1;border:none;border-radius:10px;padding:14px;font-size:15px;font-weight:700;cursor:pointer;letter-spacing:0.2px;font-family:'Public Sans',sans-serif;text-align:center;width:100%">Entrar</button>
            
            <div style="font-size:11px;color:#6b7d70;text-align:center;line-height:1.5">
                Acesso restrito à equipe de louvor.<br/>
                Senha única fornecida pela liderança.<br/>
                <span style="opacity:0.75">(protótipo: digite a senha correspondente para entrar)</span>
            </div>
        </form>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
