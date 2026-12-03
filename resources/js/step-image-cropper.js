/*
 * Formulaire d'une recette (site local) : découpe l'image d'une étape dans la photo d'une page de livre.
 * On trace un rectangle sur la page ; le navigateur découpe ce morceau et l'envoie comme image
 * de l'étape, exactement comme un fichier choisi à la main (aperçu, annulation, enregistrement).
 */

/** Plus grand côté de l'image découpée : assez pour un écran, sans alourdir la fiche. */
const MAX_SIDE = 1600;

/** En dessous (en part de la page), le rectangle est un simple clic, pas une sélection. */
const MIN_SIZE = 0.02;

const clamp = (value) => Math.min(1, Math.max(0, value));

export function stepImageCropper() {
    return {
        stepIndex: 0,
        pages: [],
        pageIndex: 0,
        selection: null,
        startPoint: null,

        open(stepIndex) {
            this.pages = [...document.querySelectorAll('[data-page-photo]')].map((image) => image.dataset.pagePhoto);

            if (this.pages.length === 0) {
                return;
            }

            this.stepIndex = stepIndex;
            this.showPage(0);
            this.$root.showModal();
        },

        showPage(pageIndex) {
            this.pageIndex = pageIndex;
            this.selection = null;
            this.startPoint = null;
        },

        /** Position du pointeur sur la page, de 0 à 1 dans chaque sens. */
        pointOn(event) {
            const box = this.$refs.page.getBoundingClientRect();

            return {
                x: clamp((event.clientX - box.left) / box.width),
                y: clamp((event.clientY - box.top) / box.height),
            };
        },

        begin(event) {
            event.preventDefault();
            this.$refs.frame.setPointerCapture(event.pointerId);
            this.startPoint = this.pointOn(event);
            this.selection = { ...this.startPoint, width: 0, height: 0 };
        },

        move(event) {
            if (! this.startPoint) {
                return;
            }

            const point = this.pointOn(event);

            this.selection = {
                x: Math.min(point.x, this.startPoint.x),
                y: Math.min(point.y, this.startPoint.y),
                width: Math.abs(point.x - this.startPoint.x),
                height: Math.abs(point.y - this.startPoint.y),
            };
        },

        end() {
            this.startPoint = null;
        },

        hasSelection() {
            return this.selection !== null && this.selection.width > MIN_SIZE && this.selection.height > MIN_SIZE;
        },

        async useSelection() {
            if (! this.hasSelection()) {
                return;
            }

            const page = this.$refs.page;
            const sourceWidth = this.selection.width * page.naturalWidth;
            const sourceHeight = this.selection.height * page.naturalHeight;
            const scale = Math.min(1, MAX_SIDE / Math.max(sourceWidth, sourceHeight));
            const canvas = document.createElement('canvas');

            canvas.width = Math.round(sourceWidth * scale);
            canvas.height = Math.round(sourceHeight * scale);
            canvas.getContext('2d').drawImage(
                page,
                this.selection.x * page.naturalWidth,
                this.selection.y * page.naturalHeight,
                sourceWidth,
                sourceHeight,
                0,
                0,
                canvas.width,
                canvas.height,
            );

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
            const stepIndex = this.stepIndex;

            this.$root.close();

            // Même chemin qu'une image choisie à la main pour cette étape.
            this.$wire.$upload(
                `form.stepPhotos.${stepIndex}`,
                new File([blob], `etape-${stepIndex + 1}.jpg`, { type: 'image/jpeg' }),
            );
        },
    };
}
