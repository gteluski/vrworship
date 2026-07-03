<?php
// Define variáveis padrão se não estiverem definidas
$simpleLayout = isset($simpleLayout) ? $simpleLayout : false;
$activeTab = isset($activeTab) ? $activeTab : 'dashboard';
$pageTitle = isset($pageTitle) ? $pageTitle : 'Ministério de Louvor';
$pageSubtitle = isset($pageSubtitle) ? $pageSubtitle : 'Metodista Vitória Régia';
$backActionUrl = isset($backActionUrl) ? $backActionUrl : null;

// Biblioteca de ícones SVG
$svgIcons = [
    'home' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="M4 11 L12 4 L20 11 V19.5 A1 1 0 0 1 19 20.5 H15 V14 H9 V20.5 H5 A1 1 0 0 1 4 19.5 Z" fill="none"/></svg>',
    'calendar' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 9.5 H20 M8 3.5 V6.5 M16 3.5 V6.5" stroke-linecap="round"/></svg>',
    'list' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="6" cy="7" r="1.4" fill="currentColor"/><circle cx="6" cy="12" r="1.4" fill="currentColor"/><circle cx="6" cy="17" r="1.4" fill="currentColor"/><path d="M10 7 H20 M10 12 H20 M10 17 H20"/></svg>',
    'chord' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="5" y="4" width="14" height="6" rx="1.2"/><path d="M8 10 V19 M12 10 V19 M16 10 V19"/><circle cx="8" cy="17" r="1.6" fill="currentColor"/><circle cx="16" cy="15" r="1.6" fill="currentColor"/></svg>',
    'settings' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><circle cx="9" cy="7" r="2.1" fill="none"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2.1" fill="none"/><line x1="4" y1="17" x2="20" y2="17"/><circle cx="10" cy="17" r="2.1" fill="none"/></svg>',
    'chevronLeft' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5 L8 12 L15 19"/></svg>',
    'chevronRight' => '<svg width="100%" height="100%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5 L16 12 L9 19"/></svg>'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Ministério de Louvor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/prototipo.css">
</head>
<body>
<div style="min-height:100vh;width:100%;background:#1d3028;color:#ccdbcd;font-family:'Public Sans',system-ui,sans-serif;overflow-x:hidden">

<?php if (!$simpleLayout): ?>
    <div style="display:flex;min-height:100vh">

        <!-- Sidebar Desktop (oculta em telas pequenas pelo CSS do protótipo) -->
        <!-- NOTA: O protótipo original oculta/exibe usando controle isDesktop. Adicionaremos uma regra CSS inline ou estilo responsivo -->
        <style>
            .sidebar {
                width: 224px;
                flex: none;
                background: #2e4e41;
                border-right: 1px solid rgba(246, 244, 241, 0.1);
                box-shadow: 2px 0 12px rgba(0, 0, 0, 0.15);
                padding: 24px 14px;
                display: flex;
                flex-direction: column;
                gap: 2px;
                position: sticky;
                top: 0;
                height: 100vh;
            }
            .main-content-wrapper {
                flex: 1;
                min-width: 0;
                display: flex;
                flex-direction: column;
            }
            @media (max-width: 899px) {
                .sidebar {
                    display: none !important;
                }
            }
        </style>

        <div class="sidebar">
            <div style="display:flex;align-items:center;gap:10px;padding:0 8px 26px 8px">
                <div style="width:36px;height:36px;border-radius:10px;overflow:hidden;flex:none">
                    <img src="../assets/logo.png" alt="Logo" style="width:100%;height:100%;object-fit:cover" onerror="this.src='../assets/logo-cream.png'" />
                </div>
                <div style="font-family:'Jost',sans-serif;font-size:12.5px;font-weight:700;color:#f6f4f1;line-height:1.3">
                    Ministério de Louvor<br/>
                    <span style="font-family:'Public Sans',sans-serif;font-size:10.5px;color:#ccdbcd;font-weight:500">Metodista Vitória Régia</span>
                </div>
            </div>

            <!-- Itens do Menu -->
            <?php
            $menuItems = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'url' => 'dashboard.php'],
                ['key' => 'calendario', 'label' => 'Calendário', 'icon' => 'calendar', 'url' => 'calendario.php'],
                ['key' => 'repertorio', 'label' => 'Repertório', 'icon' => 'list', 'url' => 'repertorio.php'],
                ['key' => 'setlist', 'label' => 'Montar Setlist', 'icon' => 'list', 'url' => 'setlist.php'],
                ['key' => 'cifra', 'label' => 'Cifras', 'icon' => 'chord', 'url' => 'cifra.php'],
                ['key' => 'configuracoes', 'label' => 'Configurações', 'icon' => 'settings', 'url' => 'configuracoes.php']
            ];

            foreach ($menuItems as $item):
                // Oculta a aba de Configurações para usuários sem perfil de administrador
                if ($item['key'] === 'configuracoes' && function_exists('isAdmin') && !isAdmin()) {
                    continue;
                }
                $active = ($activeTab === $item['key']);
                $color = $active ? '#f6f4f1' : '#ccdbcd';
                $bg = $active ? 'rgba(246,244,241,0.1)' : 'transparent';
            ?>
                <a href="<?php echo $item['url']; ?>" style="text-decoration:none;display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:9px;cursor:pointer;background:<?php echo $bg; ?>;color:<?php echo $color; ?>">
                    <div style="width:18px;height:18px;flex:none"><?php echo $svgIcons[$item['icon']]; ?></div>
                    <div style="font-size:13.5px;font-weight:600"><?php echo $item['label']; ?></div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="main-content-wrapper">
            <!-- Header Sticky Superior -->
            <div style="flex:none;position:sticky;top:0;z-index:30;background:rgba(29,48,40,0.94);backdrop-filter:blur(10px);border-bottom:1px solid rgba(246,244,241,0.1)">
                <?php if ($backActionUrl !== null): ?>
                    <!-- Modo Cabeçalho com Botão de Voltar -->
                    <div style="display:flex;align-items:center;gap:12px;padding:16px 20px;max-width:1040px;margin:0 auto;width:100%">
                        <a href="<?php echo htmlspecialchars($backActionUrl); ?>" style="width:32px;height:32px;flex:none;display:flex;align-items:center;justify-content:center;border-radius:9px;background:#2e4e41;border:1px solid rgba(246,244,241,0.12);cursor:pointer;color:#f6f4f1;text-decoration:none">
                            <div style="width:16px;height:16px"><?php echo $svgIcons['chevronLeft']; ?></div>
                        </a>
                        <div style="min-width:0">
                            <div style="font-family:'Jost',sans-serif;font-size:15px;font-weight:700;color:#f6f4f1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($pageTitle); ?></div>
                            <div style="font-size:12px;color:#ccdbcd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($pageSubtitle); ?></div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Modo Cabeçalho Padrão -->
                    <div style="padding:18px 20px;max-width:1040px;margin:0 auto;width:100%">
                        <div style="font-family:'Jost',sans-serif;font-size:19px;font-weight:700;color:#f6f4f1"><?php echo htmlspecialchars($pageTitle); ?></div>
                        <div style="font-size:12.5px;color:#ccdbcd;margin-top:2px"><?php echo htmlspecialchars($pageSubtitle); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Container Principal do Conteúdo -->
            <div style="flex:1;min-width:0;padding:24px 20px;max-width:1040px;margin:0 auto;width:100%">
<?php endif; ?>
