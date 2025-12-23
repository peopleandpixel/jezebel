import JsSIP from 'jssip';

window.WebRTCPhone = {
    ua: null,
    session: null,

    init: function(config) {
        const socket = new JsSIP.WebSocketInterface(config.wss_url);
        const configuration = {
            sockets: [socket],
            uri: `sip:${config.extension}@${config.domain}`,
            password: config.password,
            display_name: config.extension
        };

        this.ua = new JsSIP.UA(configuration);

        this.ua.on('registered', () => {
            console.log('SIP Registered');
            this.updateStatus('Online');
        });

        this.ua.on('unregistered', () => {
            console.log('SIP Unregistered');
            this.updateStatus('Offline');
        });

        this.ua.on('registrationFailed', (e) => {
            console.error('SIP Registration Failed', e);
            this.updateStatus('Error');
        });

        this.ua.on('newRTCSession', (e) => {
            this.session = e.session;

            if (this.session.direction === 'incoming') {
                console.log('Incoming call');
                // Trigger UI for incoming call
            }

            this.session.on('accepted', () => {
                console.log('Call accepted');
            });

            this.session.on('ended', () => {
                console.log('Call ended');
                this.session = null;
            });

            this.session.on('failed', () => {
                console.log('Call failed');
                this.session = null;
            });

            this.session.on('addstream', (e) => {
                const remoteAudio = document.getElementById('remoteAudio');
                remoteAudio.srcObject = e.stream;
                remoteAudio.play();
            });
        });

        this.ua.start();
    },

    call: function(target) {
        const options = {
            mediaConstraints: { audio: true, video: false }
        };
        this.ua.call(`sip:${target}@${this.ua.configuration.uri.host}`, options);
    },

    hangup: function() {
        if (this.session) {
            this.session.terminate();
        }
    },

    updateStatus: function(status) {
        const el = document.getElementById('webrtc-status');
        if (el) el.innerText = status;
    }
};
