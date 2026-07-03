<?php if (!$simpleLayout): ?>
            </div> <!-- Fim do Container Principal do Conteúdo -->

            <!-- Barra de Navegação Móvel Inferior -->
            <style>
                .bottom-nav {
                    position: sticky;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    background: rgba(29, 48, 40, 0.96);
                    backdrop-filter: blur(10px);
                    border-top: 1px solid rgba(246, 244, 241, 0.1);
                    display: flex;
                    padding: 8px 4px calc(8px + env(safe-area-inset-bottom));
                    z-index: 40;
                }
                .bottom-nav-item {
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 4px;
                    padding: 6px 2px;
                    cursor: pointer;
                    text-decoration: none;
                }
                .bottom-nav-item span {
                    font-size: 10.5px;
                    font-weight: 600;
                }
                @media (min-width: 900px) {
                    .bottom-nav {
                        display: none !important;
                    }
                }
            </style>

            <div class="bottom-nav">
                <?php
                $mobileItems = [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'url' => 'dashboard.php'],
                    ['key' => 'calendario', 'label' => 'Calendário', 'icon' => 'calendar', 'url' => 'calendario.php'],
                    ['key' => 'repertorio', 'label' => 'Repertório', 'icon' => 'list', 'url' => 'repertorio.php'],
                    ['key' => 'setlist', 'label' => 'Setlist', 'icon' => 'list', 'url' => 'setlist.php'],
                    ['key' => 'cifra', 'label' => 'Cifras', 'icon' => 'chord', 'url' => 'cifra.php'],
                    ['key' => 'configuracoes', 'label' => 'Configurações', 'icon' => 'settings', 'url' => 'configuracoes.php']
                ];

                foreach ($mobileItems as $mItem):
                    // Oculta a aba de Configurações para usuários sem perfil de administrador no menu móvel
                    if ($mItem['key'] === 'configuracoes' && function_exists('isAdmin') && !isAdmin()) {
                        continue;
                    }
                    $mActive = ($activeTab === $mItem['key']);
                    $mColor = $mActive ? '#f6f4f1' : '#ccdbcd';
                ?>
                    <a href="<?php echo $mItem['url']; ?>" class="bottom-nav-item" style="color: <?php echo $mColor; ?>;">
                        <div style="width:22px;height:22px;"><?php echo $svgIcons[$mItem['icon']]; ?></div>
                        <span><?php echo $mItem['label']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

        </div> <!-- Fim de main-content-wrapper -->
    </div> <!-- Fim do display flex (Sidebar + Content) -->
<?php endif; ?>

</div> <!-- Fim do container geral de min-height 100vh -->
</body>
</html>
