import { reactive } from 'vue';

export const store = reactive({
    email: '',
    code: '',
    loggedIn: false,
    ownSearchEntryId: null,
    ownOfferEntryId: null,
    initialized: false,
    updateTime: null,
    formMode: false,
    scrollToTopTrigger: null,
    API_URL: null,
    closed: false,
    // Text der Sperrseite aus der Tabelle mfb_status (von der API, mit HTMLPurifier gefiltert)
    closedTitle: '',
    closedMessage: '',

    clearAll() {
        this.ownSearchEntryId = null;
        this.ownOfferEntryId = null;
    },

    setEmail(inputEmail) {
        this.email = inputEmail;
    },

    setCode(code) {
        this.code = code;
    },

    setLoggedInStatus(loggedIn) {
        this.loggedIn = loggedIn;
    },

    loginAndSaveData(email, code) {
        this.login(email, code);

        localStorage.setItem("userEmail", email);
        localStorage.setItem("userCode", code);
    },

    login(email, code) {
        this.clearAll();

        this.setEmail(email);
        this.setCode(code);
        this.setLoggedInStatus(true);

        this.touch();
    },

    logout() {
        this.clearAll();

        this.setEmail('');
        this.setCode('');
        this.setLoggedInStatus(false);

        localStorage.removeItem("userEmail");
        localStorage.removeItem("userCode");

        this.touch();
    },

    setInitialized() {
        this.initialized = true;
    },

    setOwnSearchEntryId(id) {
        this.ownSearchEntryId = id;
    },

    setOwnOfferEntryId(id) {
        this.ownOfferEntryId = id;
    },

    touch() {
        this.updateTime = Date.now();
    },

    setClosed(closed, title = '', message = '') {
        this.closed = closed;
        this.closedTitle = title;
        this.closedMessage = message;
    },

    setFormMode(mode) {
        this.formMode = mode;
    },

    setScrollToTopTrigger() {
        this.scrollToTopTrigger = Date.now();
    },

    setEnvApiUrl() {
        //this.API_URL = import.meta.env.VITE_API_URL;
        this.API_URL = '/mitfahrboerse/api/';
    },
});