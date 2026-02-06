/**
 * Hotel Channel Manager - Admin JavaScript
 * Forcefully replaces QloApps Channel Manager banner links and content
 */

(function () {
    /**
     * Fungsi utama untuk mencari dan mengganti banner/tombol
     */
    function hcmForceReplace() {
        // Cari tombol "Try It Now" asli
        var $btn = $('.qlo-try-now-btn');

        // Dapatkan URL Admin Channel Manager internal kita
        var channelManagerUrl = '';
        var hcmSideBar = $('a[href*="AdminHotelChannelManager"]').first();
        if (hcmSideBar.length) {
            channelManagerUrl = hcmSideBar.attr('href');
        } else {
            var tokenMatch = window.location.search.match(/token=([a-z0-9]+)/);
            var token = tokenMatch ? tokenMatch[1] : '';
            channelManagerUrl = 'index.php?controller=AdminHotelChannelManager&token=' + token;
        }

        // 1. Jika tombol ditemukan, ganti URL dan targetnya
        if ($btn.length > 0 && $btn.attr('href').indexOf('qloapps.com') !== -1) {
            console.log("HCM: Hijacking Try It Now button");
            $btn.attr('href', channelManagerUrl)
                .attr('target', '_self')
                .css('background-color', '#00c853') // Hijau agar terlihat beda
                .html('<i class="icon-rocket"></i> Try It Now');
        }

        // 2. Ganti seluruh konten di dalam recommendation-wrapper jika berisi iklan channel manager
        var $wrapper = $('#recommendation-wrapper');
        if ($wrapper.length > 0 && $wrapper.html().indexOf('qloapps.com/channel-manager') !== -1) {
            console.log("HCM: Replacing recommendation content");

            var customBannerHtml = `
                <div class="col-sm-12">
                    <div class="banner panel" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #667eea 100%); border-radius: 10px; padding: 25px; margin-bottom: 20px; color: white;">
                        <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
                            <div class="col-md-9">
                                <h3 style="color: white; margin: 0 0 10px 0; font-weight: bold;">
                                    <i class="icon-exchange"></i> Hotel Channel Manager
                                </h3>
                                <p style="font-size: 15px; margin: 0;">
                                    Sinkronisasi booking ketersediaan kamar antara <b>Traveloka</b> & <b>Tiket.com</b> secara real-time.
                                </p>
                            </div>
                            <div class="col-md-3 text-center">
                                <a href="${channelManagerUrl}" class="btn btn-success btn-lg" style="background: #00c853; border: none; font-weight: bold; padding: 12px 30px;">
                                    <i class="icon-rocket"></i> Try It Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            $wrapper.html(customBannerHtml).addClass('hcm-replaced');
        }
    }

    // Jalankan setiap 500ms untuk memastikan banner tidak "kembali" ke asli karena AJAX
    var hcmInterval = setInterval(hcmForceReplace, 500);

    // Pastikan fungsi global loadRecommendation tidak mengganggu
    $(document).ready(function () {
        hcmForceReplace();

        // Mencoba menimpa fungsi asli jika sudah ada
        if (typeof window.loadRecommendation === 'function') {
            var originalLoad = window.loadRecommendation;
            window.loadRecommendation = function () {
                originalLoad();
                setTimeout(hcmForceReplace, 1000); // Jalankan lagi setelah AJAX selesai
            };
        }
    });

    // Batalkan interval setelah 20 detik (sudah cukup waktu untuk loading)
    setTimeout(function () {
        clearInterval(hcmInterval);
    }, 20000);
})();
