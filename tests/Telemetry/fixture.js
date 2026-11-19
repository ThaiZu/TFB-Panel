window.fixtureUnhandled = function fixtureUnhandled() {
    throw new TypeError('CANARY_EXCEPTION_PASSWORD');
};
window.fixtureRejection = function fixtureRejection() {
    return Promise.reject(new RangeError('CANARY_REJECTION_TOKEN'));
};
window.fixtureConsole = function fixtureConsole() {
    console.error('CANARY_CONSOLE_PASSWORD', {token: 'CANARY_CONSOLE_TOKEN'});
};
