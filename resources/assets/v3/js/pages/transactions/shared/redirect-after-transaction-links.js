export function redirectAfterTransactionLinks(oldI, oldJ) {
    this.links[oldI][oldJ].stored = true;
    let completed = true;
    for (let index = 0; index < this.links.length; index++) {
        if (Object.hasOwn(this.links, index)) {
            for (let innerIndex = 0; innerIndex < this.links[index].length; innerIndex++) {
                if (Object.hasOwn(this.links[index], innerIndex)) {
                    if (false === this.links[index][index].stored) {
                        completed = false;
                    }
                }
            }
        }
    }
    if (true === completed) {
        this.formStates.storedLinks = completed;
        this.showMessageOrRedirectUser();
        this.notifications.wait.show = false;
    }
}
