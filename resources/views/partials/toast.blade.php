<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    #toast-container.toast-top-left {
        top: 1rem;
        left: 1rem;
        right: auto;
        z-index: 99999;
    }

    #toast-container > .toast {
        font-family: 'Cairo', sans-serif;
        opacity: 1;
    }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    window.showToast = function (type, message) {
        if (typeof jQuery === 'undefined' || typeof toastr === 'undefined' || !message) {
            console.warn('Toastr unavailable:', message);
            return;
        }

        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-left',
            timeOut: 5000,
            extendedTimeOut: 2000,
            rtl: true,
            newestOnTop: true,
        };

        const handler = toastr[type] || toastr.success;
        handler(message);
    };

    @if (is_array(session('toast')) && filled(session('toast.message')))
        window.showToast(@json(session('toast.type', 'success')), @json(session('toast.message')));
    @elseif (session('success'))
        window.showToast('success', @json(session('success')));
    @endif
</script>
