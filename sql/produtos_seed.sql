-- ============================================================
-- produtos_seed.sql — 28 novos produtos + imagens para produtos
--                     já existentes no hexcore.sql
-- Importar DEPOIS de hexcore.sql no phpMyAdmin:
--   Ferramentas > Importar > Seleccionar ficheiro
-- ============================================================

-- ── Novas categorias ─────────────────────────────────────────
INSERT IGNORE INTO `categorias` (`titulo`, `slug`, `descricao`) VALUES
('Monitores',       'monitores',       'Monitores gaming 4K, 1440p, 240Hz e curvos'),
('Cadeiras Gaming', 'cadeiras-gaming', 'Cadeiras ergonómicas premium para gaming'),
('Streaming',       'streaming',       'Microfones, webcams, painéis de controlo e iluminação para streaming');

-- ── Imagens para produtos já existentes (hexcore.sql) ────────
UPDATE produtos SET imagem_principal = 'teclado-gaming-rgb.jpg'      WHERE sku = 'HX-K100';
UPDATE produtos SET imagem_principal = 'rato-steelseries-rival.jpg'  WHERE sku = 'HX-M500';
UPDATE produtos SET imagem_principal = 'headset-gaming-71.jpg'       WHERE sku = 'HX-H300';
UPDATE produtos SET imagem_principal = 'tapete-corsair-mm350.jpg'    WHERE sku = 'TX-XL01';
UPDATE produtos SET imagem_principal = 'ssd-nvme-1tb.jpg'            WHERE sku = 'SAM-980P-1T';
UPDATE produtos SET imagem_principal = 'ram-kingston-fury.jpg'       WHERE sku = 'KF-DDR5-32';
UPDATE produtos SET imagem_principal = 'amd_radeon_rx7600xt.jpg'    WHERE sku = 'AMD-7600XT';
UPDATE produtos SET imagem_principal = 'hub-usbc-7em1.jpg'           WHERE sku = 'HUB-C7';
UPDATE produtos SET imagem_principal = 'suporte-duplo-monitor.jpg'   WHERE sku = 'SUP-DM2';
UPDATE produtos SET imagem_principal = 'led-strip-rgb-5m.jpg'        WHERE sku = 'GOV-LED5M';
UPDATE produtos SET imagem_principal = 'router-wifi6.jpg'            WHERE sku = 'TPL-AX3K';
UPDATE produtos SET imagem_principal = 'carregador-65w-gan.jpg'      WHERE sku = 'CHG-MAG15';
UPDATE produtos SET imagem_principal = 'teclado-logitech-gpro.jpg'   WHERE sku = 'LOG-MXKEYS';
UPDATE produtos SET imagem_principal = 'teclado-steelseries-apex.jpg' WHERE sku = 'RED-K552';
UPDATE produtos SET imagem_principal = 'teclado-keychron-k2.jpg'     WHERE sku = 'ANP-2-BT';
UPDATE produtos SET imagem_principal = 'rato-logitech-g502.jpg'      WHERE sku = 'LOG-G502X';
UPDATE produtos SET imagem_principal = 'rato-razer-deathadder.jpg'   WHERE sku = 'RZR-DAV3';
UPDATE produtos SET imagem_principal = 'cpu-amd-ryzen7.jpg'          WHERE sku = 'AMD-R7-97X';
UPDATE produtos SET imagem_principal = 'cooler-noctua-d15.jpg'       WHERE sku = 'ARC-F36';
UPDATE produtos SET imagem_principal = 'tapete-steelseries-qck.jpg'  WHERE sku = 'SS-QCKHVY';
UPDATE produtos SET imagem_principal = 'switch-gigabit-8p.jpg'       WHERE sku = 'TPL-SW8G';

-- ── Variáveis de categoria ────────────────────────────────────
SET @cat_per = (SELECT id FROM categorias WHERE slug = 'perifericos');
SET @cat_hw  = (SELECT id FROM categorias WHERE slug = 'hardware');
SET @cat_acs = (SELECT id FROM categorias WHERE slug = 'acessorios');
SET @cat_il  = (SELECT id FROM categorias WHERE slug = 'iluminacao');
SET @cat_net = (SELECT id FROM categorias WHERE slug = 'networking');
SET @cat_mon = (SELECT id FROM categorias WHERE slug = 'monitores');
SET @cat_cad = (SELECT id FROM categorias WHERE slug = 'cadeiras-gaming');
SET @cat_str = (SELECT id FROM categorias WHERE slug = 'streaming');

-- ── 28 novos produtos ─────────────────────────────────────────
INSERT INTO `produtos`
  (`categoria_id`, `titulo`, `slug`, `descricao`,
   `preco`, `preco_promo`, `promo_inicio`, `promo_fim`,
   `stock`, `stock_minimo`, `sku`, `imagem_principal`, `destaque`, `keywords`)
VALUES

-- ── PERIFÉRICOS: Ratos ────────────────────────────────────────

(@cat_per,
 'Razer DeathAdder V3 HyperSpeed',
 'razer-deathadder-v3-hyperspeed',
 'Rato gaming ergonómico ultraligeiro de 55g com tecnologia HyperSpeed Wireless a 2.4GHz. Sensor Focus Pro 30K DPI e switches optomecânicos Gen-3 com 90 milhões de cliques de durabilidade.',
 69.99, NULL, NULL, NULL,
 30, 5, 'RZR-DA-V3-HS', 'razer_deathadder_v3_hyperspeed.webp', 0,
 'razer deathadder v3, rato gaming wireless, ultraligeiro, focus pro 30k, hyperspeed'),

(@cat_per,
 'Razer Basilisk V3',
 'razer-basilisk-v3',
 'Rato gaming ergonómico com scroll de inclinação HyperScroll Tilt, 11 botões programáveis e iluminação Chroma RGB de 11 zonas. Sensor Focus+ 26K DPI e switches ópticos de 3ª geração.',
 64.99, 54.99, '2026-05-01', '2026-06-30',
 35, 5, 'RZR-BSL-V3', 'razer_basilisk_v3.png', 0,
 'razer basilisk v3, rato gaming, hyperscroll tilt, chroma rgb, 11 buttons, focus+'),

-- ── PERIFÉRICOS: Teclados ─────────────────────────────────────

(@cat_per,
 'Corsair K95 RGB Platinum XT',
 'corsair-k95-rgb-platinum-xt',
 'Teclado gaming mecânico premium com switches Cherry MX Speed, 6 teclas macro dedicadas e estrutura em alumínio anodizado. Iluminação RGB por tecla, passthrough USB 2.0 e media controls com disco de alumínio.',
 149.99, NULL, NULL, NULL,
 15, 3, 'CRS-K95-RGB-XT', 'corsair_k95_rgb_platinum_xt.webp', 1,
 'corsair k95, teclado gaming mecanico, cherry mx speed, rgb, macro keys, aluminio'),

(@cat_per,
 'SteelSeries Apex Pro TKL',
 'steelseries-apex-pro-tkl',
 'Único teclado gaming com actuation ajustável por tecla de 0.1 a 4.0mm via switches OmniPoint magnéticos. Formato TKL compacto, display OLED integrado e polling rate de 8000Hz.',
 179.99, NULL, NULL, NULL,
 12, 3, 'SS-APEX-PRO-TKL', 'steelseries_apex_pro_tkl.webp', 0,
 'steelseries apex pro tkl, teclado gaming, omnipoint, actuation adjustable, 8000hz, oled'),

(@cat_per,
 'Logitech G915 TKL Wireless',
 'logitech-g915-tkl-wireless',
 'Teclado gaming TKL wireless de perfil ultra-baixo com switches GL Linear. Tecnologia LIGHTSPEED e Bluetooth simultâneos, bateria até 40 horas e retroiluminação RGB por tecla.',
 159.99, NULL, NULL, NULL,
 18, 3, 'LGT-G915-TKL-C', 'logitech_g915_tkl_carbon.png', 1,
 'logitech g915 tkl, teclado gaming wireless, lightspeed, gl switch, teclado slim, bluetooth'),

-- ── PERIFÉRICOS: Headsets ─────────────────────────────────────

(@cat_per,
 'SteelSeries Arctis Nova Pro Wireless',
 'steelseries-arctis-nova-pro-wireless',
 'Headset gaming premium com dual wireless simultâneo (2.4GHz + Bluetooth), Active Noise Cancellation e sistema de bateria hot-swap. Compatível com PC, PS4/PS5 e mobile ao mesmo tempo.',
 249.99, NULL, NULL, NULL,
 10, 3, 'SS-ARCTIS-NOVA-PRO-W', 'steelseries_arctis_nova_pro_wireless_black.webp', 1,
 'steelseries arctis nova pro wireless, headset gaming, anc, noise cancelling, dual wireless, ps5'),

(@cat_per,
 'HyperX Cloud III',
 'hyperx-cloud-iii',
 'Headset gaming com drivers de 53mm DTS Headphone:X e almofadas memory foam ultra-confortáveis. Microfone cardióide destacável com cancelamento de ruído. Compatível com PC, PS, Xbox e Mobile via 3.5mm.',
 99.99, 89.99, '2026-05-01', '2026-06-30',
 20, 5, 'HPX-CLOUD-III-BLK', 'hyperx_cloud_iii_black.jpg', 0,
 'hyperx cloud iii, headset gaming, 53mm drivers, memory foam, multiplatform, dts'),

(@cat_per,
 'Logitech G733 Wireless',
 'logitech-g733-wireless',
 'Headset gaming wireless LIGHTSPEED com drivers PRO-G e microfone Blue VO!CE com 6 filtros de voz ajustáveis. Bateria até 29 horas e design colorido leve.',
 119.99, NULL, NULL, NULL,
 20, 5, 'LGT-G733-BLK', 'logitech_g733.jpg', 0,
 'logitech g733, headset gaming wireless, lightspeed, blue voice, colorido, preto'),

-- ── PERIFÉRICOS: Comandos ─────────────────────────────────────

(@cat_per,
 'Xbox Wireless Controller Carbon Black',
 'xbox-wireless-controller-carbon-black',
 'Comando oficial Xbox com textured grip nas zonas de agarre, botão Share dedicado e conector 3.5mm para headset. Compatível com Xbox Series X|S, Xbox One, Windows 10/11 e Android via Bluetooth.',
 59.99, NULL, NULL, NULL,
 40, 10, 'XBX-CTRL-CB-2021', 'xbox_controller_carbon_black.jpg', 0,
 'xbox wireless controller, comando xbox, carbon black, series x, windows 11, bluetooth'),

(@cat_per,
 'Sony DualSense Wireless',
 'sony-dualsense-wireless',
 'Comando PS5 com gatilhos adaptativos de força variável e feedback háptico de alta definição. Microfone integrado, botão Create e touchpad capacitivo. A experiência definitiva de PS5.',
 69.99, NULL, NULL, NULL,
 35, 10, 'SNY-DUALSENSE-WHT', 'sony_dualsense_white.jpg', 0,
 'sony dualsense, comando ps5, haptic feedback, adaptive triggers, ps5 controller, white'),

-- ── HARDWARE: GPUs ────────────────────────────────────────────

(@cat_hw,
 'ASUS ROG Strix RTX 4060 Ti OC 8GB',
 'asus-rog-strix-rtx-4060-ti-oc-8gb',
 'Placa gráfica NVIDIA RTX 4060 Ti 8GB GDDR6 com design ROG STRIX Triple-Fan e Aura Sync RGB. DLSS 3, ray tracing e clock boost de 2595 MHz. Ideal para 1080p e 1440p gaming.',
 399.99, 369.99, '2026-05-01', '2026-06-30',
 8, 2, 'ASU-ROG-RTX4060TI-O8G', 'asus_rog_rtx4060ti.png', 1,
 'rtx 4060 ti, gpu gaming, asus rog strix, dlss 3, ray tracing, nvidia geforce, 8gb gddr6'),

-- ── HARDWARE: CPUs ────────────────────────────────────────────

(@cat_hw,
 'AMD Ryzen 7 7700X',
 'amd-ryzen-7-7700x',
 'Processador AMD Ryzen 7 7700X com 8-core/16-thread e arquitectura Zen 4 no socket AM5. Frequências Base 4.5GHz / Boost 5.4GHz. TDP 105W com suporte nativo a DDR5 e PCIe 5.0.',
 289.99, NULL, NULL, NULL,
 15, 3, 'AMD-R7-7700X', 'amd_ryzen7_7700x.jpg', 0,
 'ryzen 7 7700x, processador amd, am5, zen 4, ddr5, 8-core, pcie 5'),

(@cat_hw,
 'Intel Core i5-14600K',
 'intel-core-i5-14600k',
 'Processador Intel Core i5-14600K com 14-core (6P+8E) e Turbo Boost até 5.3GHz. Desbloqueado para overclock. Suporta DDR5 e DDR4 na plataforma LGA1700 (Raptor Lake Refresh).',
 269.99, NULL, NULL, NULL,
 15, 3, 'INT-I5-14600K', 'intel_i5_14600k.jpg', 1,
 'intel i5 14600k, processador intel, lga1700, overclock, raptor lake refresh, ddr5'),

-- ── HARDWARE: SSDs ────────────────────────────────────────────

(@cat_hw,
 'Samsung 980 Pro 2TB NVMe PCIe 4.0',
 'samsung-980-pro-2tb-nvme',
 'SSD NVMe PCIe 4.0 M.2 2280 com velocidade de leitura até 7000 MB/s e escrita até 6900 MB/s. 2TB para jogos e criação de conteúdo com protecção AES 256-bit.',
 149.99, 129.99, '2026-05-01', '2026-06-30',
 20, 5, 'SAM-980PRO-2TB', 'samsung_980_pro_2tb.jpg', 1,
 'samsung 980 pro, ssd nvme, pcie 4.0, m.2, 2tb, 7000mbs, velocidade'),

(@cat_hw,
 'WD Black SN850X 1TB NVMe PCIe 4.0',
 'wd-black-sn850x-1tb-nvme',
 'SSD gaming NVMe PCIe 4.0 M.2 com leitura até 7300 MB/s e Game Mode 2.0. Optimizado para PS5 e PC gaming. Disponível com heatsink opcional.',
 99.99, NULL, NULL, NULL,
 25, 5, 'WD-SN850X-1TB', 'wd_black_sn850x_1tb.jpg', 0,
 'wd black sn850x, ssd nvme, pcie 4, 1tb, gaming, ps5 compatible, 7300mbs'),

-- ── HARDWARE: RAM ─────────────────────────────────────────────

(@cat_hw,
 'Corsair Vengeance RGB DDR5 32GB 5600MHz',
 'corsair-vengeance-rgb-ddr5-32gb-5600mhz',
 'Kit de memória DDR5 32GB (2×16GB) a 5600MHz CL36 com iluminação RGB individual por módulo e perfis XMP 3.0 para overclock plug-and-play. Compatível com Intel e AMD AM5.',
 94.99, NULL, NULL, NULL,
 22, 5, 'CRS-CMH32GX5M2B5600C36', 'corsair_vengeance_rgb_ddr5_32gb_black.webp', 0,
 'corsair vengeance ddr5, ram 32gb, ddr5 5600mhz, rgb, xmp 3, am5, intel'),

-- ── HARDWARE: Placas-mãe ──────────────────────────────────────

(@cat_hw,
 'ASUS ROG Strix B650E-F Gaming WiFi',
 'asus-rog-strix-b650e-f-gaming-wifi',
 'Placa-mãe AMD AM5 com chipset B650E, WiFi 6E e PCIe 5.0 M.2. Suporta Ryzen 7000 com 4 DIMM DDR5 até 6400MHz+. 2.5G LAN, VRM robusto para OC e Aura Sync RGB.',
 279.99, NULL, NULL, NULL,
 8, 2, 'ASU-ROG-B650E-F-WIFI', 'asus_rog_b650e_f_gaming_wifi.png', 0,
 'asus rog b650e-f, placa mae am5, b650e, wifi 6e, pcie 5.0, ryzen 7000, ddr5'),

-- ── ACESSÓRIOS ────────────────────────────────────────────────

(@cat_acs,
 'Corsair MM700 RGB Extended 930×400mm',
 'corsair-mm700-rgb-extended',
 'Tapete gaming XL (930×400×4mm) com iluminação Corsair iCUE RGB perimetral de 12 zonas, superfície de controlo optimizada para baixo e médio DPI e base de borracha antiderrapante.',
 54.99, NULL, NULL, NULL,
 30, 5, 'CRS-MM700-RGB-3XL', 'corsair_mm700_rgb_extended.webp', 0,
 'corsair mm700, tapete gaming, mousepad xl, rgb, 930mm, gaming desk mat'),

-- ── ILUMINAÇÃO ────────────────────────────────────────────────

(@cat_il,
 'Govee Smart LED Strip RGBIC 5m',
 'govee-smart-led-strip-rgbic-5m',
 'Fita LED RGBIC 5m com cores independentes em cada segmento para efeitos gradiente e arco-íris. Controlo por app Govee Home, compatível com Alexa, Google Home e Matter.',
 24.99, NULL, NULL, NULL,
 50, 10, 'GOV-H61B6-5M', 'govee_rgbic_led_strip.png', 0,
 'govee led, fita led rgb, rgbic, smart home, alexa, google home, gaming room setup'),

-- ── NETWORKING ────────────────────────────────────────────────

(@cat_net,
 'ASUS RT-AX88U Pro AX6000',
 'asus-rt-ax88u-pro-ax6000',
 'Router WiFi 6 AX6000 dual-band com processador quad-core 1.8GHz, 8 portas Gigabit LAN e AiProtection Pro (TrendMicro). OFDMA e MU-MIMO para redes de alta densidade e gaming.',
 219.99, NULL, NULL, NULL,
 12, 3, 'ASU-RT-AX88U-PRO', 'asus_rt_ax88u_pro.jpg', 1,
 'asus rt-ax88u pro, router wifi 6, ax6000, gaming router, aiprotection, 8-port gigabit'),

(@cat_net,
 'TP-Link Archer AX6000',
 'tplink-archer-ax6000',
 'Router WiFi 6 AX6000 com processador Intel 1.8GHz quad-core e 8 portas Gigabit. OFDMA bidirecional, 4 antenas de alta potência e OneMesh para expandir a rede em malha.',
 184.99, NULL, NULL, NULL,
 15, 3, 'TPL-ARCHER-AX6000', 'router-wifi6.jpg', 0,
 'tp-link archer ax6000, router wifi 6, ax6000, gigabit, onemesh, intel cpu'),

-- ── MONITORES ─────────────────────────────────────────────────

(@cat_mon,
 'LG 27GP950-B UltraGear 4K Nano IPS 144Hz',
 'lg-27gp950b-ultragear-4k-nano-ips-144hz',
 'Monitor gaming 27" 4K UHD Nano IPS a 144Hz (160Hz overclocked) com 1ms GTG. HDMI 2.1, DisplayPort 1.4, HDR 600, 98% DCI-P3. Certificado G-Sync e FreeSync Premium Pro.',
 549.99, NULL, NULL, NULL,
 8, 2, 'LG-27GP950B', 'lg_27gp950b_ultragear_4k.jpg', 1,
 'lg 27gp950, monitor 4k gaming, 144hz, hdmi 2.1, freesync, g-sync, nano ips, hdr 600'),

(@cat_mon,
 'Samsung Odyssey G7 32" QLED 1440p 240Hz',
 'samsung-odyssey-g7-32-qled-1440p-240hz',
 'Monitor gaming curvo 32" QLED a 2560×1440p / 240Hz com curvatura 1000R e 1ms GTG. DisplayHDR 600, G-Sync Compatible, FreeSync Premium Pro. Design sem encadear com ajuste completo.',
 499.99, 449.99, '2026-05-01', '2026-06-30',
 10, 2, 'SAM-ODY-G7-32', 'samsung_odyssey_g7_32.jpg', 0,
 'samsung odyssey g7, monitor gaming curvo, 1440p 240hz, qled, freesync, hdr600, 1000r'),

-- ── CADEIRAS GAMING ───────────────────────────────────────────

(@cat_cad,
 'Secretlab TITAN Evo 2022',
 'secretlab-titan-evo-2022',
 'Cadeira gaming topo de gama com estofamento NEO Hybrid Leatherette, lombares magnéticas 4-way L-ADAPT e apoios de braços 4D. Estrutura em aço com pistão de gás Classe 4. Aprovada por fisioterapeutas.',
 449.99, NULL, NULL, NULL,
 5, 2, 'SL-TITAN-EVO-2022-BLK', 'secretlab_titan_evo_2022_black.jpg', 0,
 'secretlab titan evo, cadeira gaming, gaming chair, lombar 4-way, 4d armrest, neo leatherette'),

-- ── STREAMING ─────────────────────────────────────────────────

(@cat_str,
 'Elgato Stream Deck MK.2',
 'elgato-stream-deck-mk2',
 'Painel de controlo para streaming com 15 teclas LCD personalizáveis. Automatiza OBS Studio, Twitch, YouTube, Spotify e centenas de apps via plugins. Inclui suporte ajustável.',
 149.99, NULL, NULL, NULL,
 15, 3, 'ELG-STREAM-DECK-MK2', 'elgato_stream_deck_mk2.jpg', 1,
 'elgato stream deck mk2, painel streaming, obs control, twitch, youtube, lcd keys, plugins'),

(@cat_str,
 'Razer Seiren V3 Mini',
 'razer-seiren-v3-mini',
 'Microfone USB compacto com cápsula de 25mm em padrão cardióide. Plug-and-play sem drivers, controlo de ganho e botão mute táctil com LED de estado. Ideal para streaming e calls.',
 49.99, NULL, NULL, NULL,
 25, 5, 'RZR-SEIREN-V3-MINI', 'razer_seiren_v3_mini.webp', 0,
 'razer seiren v3 mini, microfone streaming, usb mic, cardioide, plug and play, gaming mic'),

(@cat_str,
 'Logitech Brio 4K Ultra HD Webcam',
 'logitech-brio-4k-ultra-hd-webcam',
 'Webcam 4K Ultra HD com HDR e autofoco RightLight 3. Campo de visão ajustável 65°/78°/90°, microfone stereo com supressão de ruído e compatibilidade com Windows Hello.',
 169.99, NULL, NULL, NULL,
 18, 3, 'LGT-BRIO-4K-960', 'logitech_brio_4k.png', 1,
 'logitech brio 4k, webcam, 4k streaming, hdr, rightlight, autofocus, windows hello'),

(@cat_str,
 'Elgato Key Light Air',
 'elgato-key-light-air',
 'Painel LED de estúdio com 1400 lúmenes e temperatura de cor ajustável de 2900K a 7000K para streaming e videochamadas. Controlo via app Elgato Control Center e compatível com Stream Deck.',
 84.99, NULL, NULL, NULL,
 20, 5, 'ELG-KEY-LIGHT-AIR', 'elgato_key_light_air.jpg', 0,
 'elgato key light air, luz streaming, studio light, led panel, temperatura cor, stream deck');
