/*
| Shared notification bridge (B9).
|
| Reuses the existing renderers instead of introducing a toast library:
|   - portal pages      -> window.IkapiToast        (<x-ikapi.toast>)
|   - buyer pages       -> window.IkapiBuyerToast   (data-ikapi-buyer-toast)
|   - demo/reference    -> window.IkapiNotice       (demo notice renderer)
|   - everything else   -> window.IkapiFlash        (<x-ikapi.flash> alert region, always loaded)
|
| Success notifications must only be requested after a real success response (see
| docs/backend/frontend-integration/05-shared-form-and-http-contracts.md).
*/

export function notify(message, variant = 'success') {
    if (typeof message !== 'string' || message === '') return false;

    if (variant === 'success' && window.IkapiToast && window.IkapiToast.show) {
        return window.IkapiToast.show(message);
    }
    if (window.IkapiBuyerToast && window.IkapiBuyerToast.show) {
        return window.IkapiBuyerToast.show(message);
    }
    if (window.IkapiNotice && window.IkapiNotice.show) {
        return window.IkapiNotice.show(message, variant);
    }
    if (window.IkapiFlash && window.IkapiFlash.show) {
        return window.IkapiFlash.show(message, variant);
    }
    return false;
}

export function notifySuccess(message) {
    return notify(message, 'success');
}

export function notifyError(message) {
    return notify(message, 'error');
}

export function notifyInfo(message) {
    return notify(message, 'info');
}
