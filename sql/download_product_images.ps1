# ============================================================
# download_product_images.ps1
# Descarrega as imagens dos produtos para uploads/produtos/
# Executar de qualquer directoria — usa paths absolutos
# ============================================================

$destDir = "E:\xampp\htdocs\hexcore\uploads\produtos"
New-Item -ItemType Directory -Force -Path $destDir | Out-Null

$headers = @{
    "User-Agent" = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36"
    "Accept"     = "image/webp,image/apng,image/*,*/*;q=0.8"
    "Referer"    = "https://www.google.com/"
}

$images = @(
    @{ file = "logitech_g502x_plus_black.png";                   url = "https://resource.logitechg.com/w_544,h_466,ar_7:6,c_pad,q_auto,f_auto,dpr_1.0/d_transparent.gif/content/dam/gaming/en/products/g502x-plus/gallery/g502x-plus-gallery-1-black.png" },
    @{ file = "razer_deathadder_v3_hyperspeed.webp";             url = "https://assets2.razerzone.com/images/pnx.assets/ef0800b3d46c633e4fac8bedf33fc991/dav3hyperspeed-desktop-hero.webp" },
    @{ file = "razer_basilisk_v3.png";                           url = "https://assets2.razerzone.com/pages/basilisk-v3-4D578898E8144Le8da21dde32b7a9f5f/basilisk.png" },
    @{ file = "corsair_k95_rgb_platinum_xt.webp";                url = "https://assets.corsair.com/image/upload/c_pad,q_85,h_1100,w_1100,f_auto/products/Gaming-Keyboards/CH-9127411-NA/Gallery/K95_PLATINUM_RGB_XT_01.webp" },
    @{ file = "steelseries_apex_pro_tkl.webp";                   url = "https://images.ctfassets.net/hmm5mo4qf4mf/5T6OTTzl1B5zaX1nILPFw4/186d8f786745424cdd8770cda23623af/apex_pro_tkl_wl_img_buy_01.png?fm=webp&q=90&fit=scale&w=1920" },
    @{ file = "logitech_g915_tkl_carbon.png";                    url = "https://resource.logitechg.com/w_544,h_466,ar_7:6,c_pad,q_auto,f_auto,dpr_1.0/d_transparent.gif/content/dam/gaming/en/products/g915-tkl/g915-tkl-gallery/us-g915-tkl-carbon-gallery-topdown.png" },
    @{ file = "steelseries_arctis_nova_pro_wireless_black.webp"; url = "https://images.ctfassets.net/hmm5mo4qf4mf/3KlREurbFlRiCfbskvk9ax/d1bc09812fd45843bd7df9fc9cb033f9/arctis_nova_pro_wl_black_ps_img_buy_1.png__1920x1080_crop-fit_optimize_subsampling-2-239.png?fm=webp&q=90&fit=scale&w=1920" },
    @{ file = "hyperx_cloud_iii_black.jpg";                      url = "https://hyperx.com/cdn/shop/files/hyperx_cloud_iii_black_66x0048_main_1_c352faf1-cd4b-4be0-b3cb-2d49d3581ae9.jpg?v=1775587372" },
    @{ file = "logitech_g733.jpg";                               url = "https://c1.neweggimages.com/productimage/nb640/26-197-401-01.jpg" },
    @{ file = "xbox_controller_carbon_black.jpg";                url = "https://cms-assets.xboxservices.com/assets/62/96/62965c6a-429c-47b1-b901-ff69a6081d43.jpg" },
    @{ file = "sony_dualsense_white.jpg";                        url = "https://media.direct.playstation.com/is/image/sierialto/dualsense-hero-1?fmt=jpg" },
    @{ file = "asus_rog_rtx4060ti.png";                          url = "https://dlcdnwebimgs.asus.com/files/media/3A0B48C1-82EB-4716-84E7-9C343E5A28FE/v1/img/kv/pd.png" },
    @{ file = "amd_radeon_rx7600xt.jpg";                         url = "https://c1.neweggimages.com/productimage/nb640/14-137-797-V01.jpg" },
    @{ file = "amd_ryzen7_7700x.jpg";                            url = "https://c1.neweggimages.com/productimage/nb640/19-113-768-01.jpg" },
    @{ file = "intel_i5_14600k.jpg";                             url = "https://c1.neweggimages.com/productimage/nb640/19-118-470-07.jpg" },
    @{ file = "samsung_980_pro_2tb.jpg";                         url = "https://c1.neweggimages.com/productimage/nb640/20-147-796-V01.jpg" },
    @{ file = "wd_black_sn850x_1tb.jpg";                         url = "https://c1.neweggimages.com/productimage/nb640/20-250-243-01.jpg" },
    @{ file = "corsair_vengeance_rgb_ddr5_32gb_black.webp";      url = "https://assets.corsair.com/image/upload/c_pad,q_85,h_1100,w_1100,f_auto/products/Memory/vengeance-rgb-ddr5-blk-config/Gallery/Vengeance-RGB-DDR5-2UP-BLACK_01.webp" },
    @{ file = "asus_rog_b650e_f_gaming_wifi.png";                url = "https://dlcdnwebimgs.asus.com/files/media/398D9060-E4B9-4A5E-B3AC-53FE4DC9144E/v1/img/kv/ROG-Strix-B650E-F-Gaming.png" },
    @{ file = "corsair_mm700_rgb_extended.webp";                 url = "https://assets.corsair.com/image/upload/c_pad,q_85,h_1100,w_1100,f_auto/products/Gaming-Mousepads/base-mm700-rgb-config/Gallery/MM700_RGB_3XL_01.webp" },
    @{ file = "govee_rgbic_led_strip.png";                       url = "https://cdn.shopify.com/s/files/1/0512/3489/8105/files/H61B6_f5b9c342-e285-4081-b15e-792a6c8a1218.png?v=1764665878" },
    @{ file = "asus_rt_ax88u_pro.jpg";                           url = "https://dlcdnwebimgs.asus.com/files/media/844d4248-5c3c-4b63-9b89-a6a6cdb21e53/v1/img/kv.jpg" },
    @{ file = "tplink_archer_ax6000.jpg";                        url = "https://static.tp-link.com/AX6000_01_large_1544079601279q.jpg" },
    @{ file = "lg_27gp950b_ultragear_4k.jpg";                    url = "https://media.us.lg.com/transform/ecomm-PDPGallery-1100x730/3ed53967-a516-4a2c-b4eb-d7d9a353bf3d/md08000330-large01-jpg?io=transform:fill,width:1536" },
    @{ file = "samsung_odyssey_g7_32.jpg";                       url = "https://c1.neweggimages.com/productimage/nb640/24-022-816-V01.jpg" },
    @{ file = "secretlab_titan_evo_2022_black.jpg";              url = "https://images.secretlab.co/theme/common/2022-titan-evo-gallery-04-min.jpg" },
    @{ file = "elgato_stream_deck_mk2.jpg";                      url = "https://res.cloudinary.com/elgato-pwa/image/upload/q_auto,f_auto/w_480/v1747730943/Products/10GBL9901%20%28Stream%20Deck%20MK.2%20Scissor%20Key%29/ATF/atfconfig/15.jpg" },
    @{ file = "razer_seiren_v3_mini.webp";                       url = "https://assets2.razerzone.com/images/pnx.assets/a34ce88a7dc7b7284f989170a15f1c15/seiren-v3-mini-hero.webp" },
    @{ file = "logitech_brio_4k.png";                            url = "https://resource.logitech.com/w_692,c_lpad,ar_4:3,q_auto,f_auto,dpr_1.0/d_transparent.gif/content/dam/logitech/en/products/webcams/brio/gallery/brio-gallery-1.png?v=1" },
    @{ file = "elgato_key_light_air.jpg";                        url = "https://res.cloudinary.com/elgato-pwa/image/upload/q_auto,f_auto/v1678959308/Products/10LAB9901/above-the-fold/desktop/key-light-air-01_jhc5qp.jpg" }
)

$ok  = 0
$err = 0

Write-Host "`nA descarregar $($images.Count) imagens para $destDir`n" -ForegroundColor Cyan

foreach ($img in $images) {
    $dest = Join-Path $destDir $img.file
    try {
        Invoke-WebRequest -Uri $img.url -OutFile $dest -Headers $headers -TimeoutSec 30 -UseBasicParsing -ErrorAction Stop
        $size = [math]::Round((Get-Item $dest).Length / 1KB, 1)
        Write-Host "  [OK] $($img.file) ($size KB)" -ForegroundColor Green
        $ok++
    } catch {
        Write-Host "  [FAIL] $($img.file)" -ForegroundColor Red
        Write-Host "         $_" -ForegroundColor DarkRed
        $err++
    }
}

Write-Host "`n── Resultado ──────────────────────────────────" -ForegroundColor Cyan
Write-Host "  Sucesso : $ok / $($images.Count)" -ForegroundColor Green
if ($err -gt 0) {
    Write-Host "  Falhas  : $err (substituir manualmente ou re-tentar)" -ForegroundColor Yellow
}
Write-Host ""
