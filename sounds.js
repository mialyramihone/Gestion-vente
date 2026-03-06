
const SoundManager = {
    init() {
        this.successSound = new Audio('sounds/success.mp3');
        this.errorSound = new Audio('sounds/error.mp3');
        this.loginSound = new Audio('sounds/login.mp3'); 
        this.logoutSound = new Audio('sounds/logout.mp3'); 
        
        this.successSound.load();
        this.errorSound.load();
        this.loginSound.load();
        this.logoutSound.load();
        
        console.log('Sons chargés');
    },
    
    play(sound, volume = 0.5) {
        try {
            sound.volume = volume;
            sound.currentTime = 0;
            
            setTimeout(() => {
                sound.play().catch(e => {
                    console.log('Son bloqué par le navigateur:', e);
                });
            }, 100);
        } catch(e) {
            console.log('Erreur son:', e);
        }
    },
    
    playSuccess() {
        this.play(this.successSound);
    },
    
    playError() {
        this.play(this.errorSound);
    },
    
    playLogin() {
        this.play(this.loginSound);
    },
    
    playLogout() {
        this.play(this.logoutSound);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    SoundManager.init();
});