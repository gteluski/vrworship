<?php
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

$activeTab = 'dashboard';
$pageTitle = 'Olá, Equipe!';
$pageSubtitle = 'Bem-vindo ao painel do ministério · Metodista Vitória Régia';
include_once __DIR__ . '/../includes/header.php';
?>

<!-- Estilos Específicos para o Dashboard -->
<style>
    .dash-grid {
        display: grid;
        grid-template-columns: 2fr 1.2fr;
        gap: 16px;
        animation: lv-fadein .35s ease;
    }
    @media (max-width: 767px) {
        .dash-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="dash-grid">
    <!-- Coluna da Esquerda: Escala -->
    <div style="background:#2e4e41;border:1px solid rgba(246,244,241,0.1);box-shadow:0 4px 16px rgba(0,0,0,0.22);border-radius:16px;padding:20px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <div style="font-family:'Jost',sans-serif;font-size:15px;font-weight:700;color:#f6f4f1">Escala deste mês</div>
            <a href="calendario.php" style="font-size:12px;color:#f6f4f1;font-weight:600;text-decoration:none">ver tudo</a>
        </div>
        
        <div style="display:flex;flex-direction:column;gap:10px">
            <!-- Evento 1 -->
            <div style="background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:12px;padding:13px 14px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:9px">
                    <div style="font-size:13px;font-weight:700;color:#f6f4f1;text-transform:capitalize">Dom, 05 de Julho</div>
                    <div style="font-size:10.5px;font-weight:700;letter-spacing:0.4px;color:#2C87CD;background:rgba(44,135,205,0.15);padding:3px 8px;border-radius:6px;text-transform:uppercase">Celebração</div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:7px">
                    <!-- Membro 1 -->
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Dirigente</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Matheus</span>
                    </div>
                    <!-- Membro 2 -->
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Teclado</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Sarah</span>
                    </div>
                    <!-- Membro 3 -->
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Violão</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Lucas</span>
                    </div>
                    <!-- Vaga Aberta -->
                    <div style="display:flex;align-items:center;gap:5px;background:rgba(201,120,74,0.12);border:1px dashed #C9784A;border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#e0a37e">Bateria</span>
                        <span style="font-size:11px;color:#e0a37e;font-weight:600">vaga aberta</span>
                    </div>
                </div>
            </div>

            <!-- Evento 2 -->
            <div style="background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:12px;padding:13px 14px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:9px">
                    <div style="font-size:13px;font-weight:700;color:#f6f4f1;text-transform:capitalize">Dom, 12 de Julho</div>
                    <div style="font-size:10.5px;font-weight:700;letter-spacing:0.4px;color:#2C87CD;background:rgba(44,135,205,0.15);padding:3px 8px;border-radius:6px;text-transform:uppercase">Celebração</div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:7px">
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Dirigente</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Sarah</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Guitarra</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">André</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:5px;background:rgba(201,120,74,0.12);border:1px dashed #C9784A;border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#e0a37e">Baixo</span>
                        <span style="font-size:11px;color:#e0a37e;font-weight:600">vaga aberta</span>
                    </div>
                </div>
            </div>

            <!-- Evento 3 -->
            <div style="background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:12px;padding:13px 14px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:9px">
                    <div style="font-size:13px;font-weight:700;color:#f6f4f1;text-transform:capitalize">Dom, 19 de Julho</div>
                    <div style="font-size:10.5px;font-weight:700;letter-spacing:0.4px;color:#8B4DB8;background:rgba(139,77,184,0.15);padding:3px 8px;border-radius:6px;text-transform:uppercase">Jovens</div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:7px">
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Dirigente</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Gabriel</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:5px;background:#2e4e41;border:1px solid rgba(246,244,241,0.08);border-radius:7px;padding:5px 9px">
                        <span style="font-size:11px;color:#ccdbcd">Teclado</span>
                        <span style="font-size:11.5px;color:#f6f4f1;font-weight:600">Daniel</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Coluna da Direita: Apresentação e Atalhos -->
    <div style="display:flex;flex-direction:column;gap:16px">
        <!-- Card Próxima Apresentação -->
        <div style="background:linear-gradient(155deg,#2e4e41,#1d3028);border:1px solid rgba(246,244,241,0.14);box-shadow:0 4px 16px rgba(0,0,0,0.22);border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:6px">
            <div style="font-size:12px;color:#ccdbcd;font-weight:600;text-transform:uppercase;letter-spacing:0.4px">Próxima apresentação</div>
            <div style="font-family:'Jost',sans-serif;font-size:22px;font-weight:700;color:#f6f4f1">Dom, 05 de Julho</div>
            <div style="font-size:13px;color:#ccdbcd">Culto de Celebração - 19:00</div>
            <div style="margin-top:8px;display:flex;align-items:baseline;gap:6px">
                <span style="font-family:'Jost',sans-serif;font-size:30px;font-weight:700;color:#f6f4f1">2</span>
                <span style="font-size:12.5px;color:#ccdbcd">dias restantes</span>
            </div>
        </div>

        <!-- Atalhos rápidos -->
        <div style="background:#2e4e41;border:1px solid rgba(246,244,241,0.1);box-shadow:0 4px 16px rgba(0,0,0,0.22);border-radius:16px;padding:18px;display:flex;flex-direction:column;gap:10px">
            <div style="font-family:'Jost',sans-serif;font-size:13px;font-weight:700;color:#f6f4f1;margin-bottom:2px">Atalhos</div>
            
            <!-- Atalho 1: Repertório -->
            <a href="repertorio.php" style="text-decoration:none;display:flex;align-items:center;gap:12px;background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:11px;padding:12px 13px;cursor:pointer">
                <div style="width:30px;height:30px;flex:none;border-radius:8px;background:rgba(246,244,241,0.08);display:flex;align-items:center;justify-content:center">
                    <div style="width:16px;height:16px;color:#f6f4f1"><?php echo $svgIcons['list']; ?></div>
                </div>
                <div style="font-size:13.5px;font-weight:600;color:#ccdbcd">Ver Repertório</div>
            </a>

            <!-- Atalho 2: Calendário -->
            <a href="calendario.php" style="text-decoration:none;display:flex;align-items:center;gap:12px;background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:11px;padding:12px 13px;cursor:pointer">
                <div style="width:30px;height:30px;flex:none;border-radius:8px;background:rgba(246,244,241,0.08);display:flex;align-items:center;justify-content:center">
                    <div style="width:16px;height:16px;color:#f6f4f1"><?php echo $svgIcons['calendar']; ?></div>
                </div>
                <div style="font-size:13.5px;font-weight:600;color:#ccdbcd">Calendário Geral</div>
            </a>

            <!-- Atalho 3: Cifras -->
            <a href="cifra.php" style="text-decoration:none;display:flex;align-items:center;gap:12px;background:#1d3028;border:1px solid rgba(204,219,205,0.14);border-radius:11px;padding:12px 13px;cursor:pointer">
                <div style="width:30px;height:30px;flex:none;border-radius:8px;background:rgba(246,244,241,0.08);display:flex;align-items:center;justify-content:center">
                    <div style="width:16px;height:16px;color:#f6f4f1"><?php echo $svgIcons['chord']; ?></div>
                </div>
                <div style="font-size:13.5px;font-weight:600;color:#ccdbcd">Minhas Cifras</div>
            </a>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
