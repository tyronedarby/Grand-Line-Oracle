export function installPosterSharing() {
    const controls = document.querySelector('[data-poster-share]');
    if (!controls) return;

    const shareButton = controls.querySelector('[data-share]');
    const copyButton = controls.querySelector('[data-copy]');
    const downloadButton = controls.querySelector('[data-download]');
    const status = controls.querySelector('[role=status]');
    const link = controls.querySelector('input');
    const poster = document.querySelector('#wanted-poster');
    const title = controls.dataset.title;

    async function copyLink() {
        try {
            await navigator.clipboard.writeText(link.value);
            status.textContent = 'Poster link copied.';
        } catch {
            link.focus();
            link.select();
            status.textContent = 'Copy the selected link to share it.';
        }
    }

    shareButton.hidden = false;
    shareButton.addEventListener('click', async () => {
        status.textContent = '';
        if (!navigator.share) {
            await copyLink();
            return;
        }
        try {
            await navigator.share({ title, url: link.value });
        } catch (error) {
            if (error.name !== 'AbortError') await copyLink();
        }
    });
    copyButton.hidden = false;
    copyButton.addEventListener('click', copyLink);

    downloadButton.hidden = false;
    downloadButton.addEventListener('click', async () => {
        downloadButton.disabled = true;
        status.textContent = '';
        try {
            const { blob, usedAvatar } = await makePosterImage(poster);
            const url = URL.createObjectURL(blob);
            const download = document.createElement('a');
            download.href = url;
            download.download = controls.dataset.filename;
            document.body.append(download);
            download.click();
            download.remove();
            setTimeout(() => URL.revokeObjectURL(url), 30_000);
            status.textContent = poster.querySelector('img') && !usedAvatar
                ? 'Poster saved with the compass because the profile photo could not be included.'
                : 'Poster image ready to share.';
        } catch {
            status.textContent = 'Could not download the image. You can still share the poster link.';
        } finally {
            downloadButton.disabled = false;
        }
    });
}

async function makePosterImage(poster) {
    const canvas = document.createElement('canvas');
    canvas.width = 960;
    canvas.height = 1200;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Canvas unavailable');

    context.fillStyle = '#e5cf9e';
    context.fillRect(0, 0, 960, 1200);
    context.strokeStyle = '#8c724a';
    context.lineWidth = 4;
    context.strokeRect(20, 20, 920, 1160);
    context.lineWidth = 2;
    context.strokeRect(30, 30, 900, 1140);
    context.fillStyle = '#46351c';
    context.textAlign = 'center';
    context.font = 'bold 124px Georgia, serif';
    context.fillText('WANTED', 480, 170);
    context.font = 'bold 42px Georgia, serif';
    context.fillText('DEAD OR ALIVE', 480, 235);

    context.fillStyle = '#d5ba85';
    context.fillRect(140, 280, 680, 460);
    const photo = poster.querySelector('img');
    let usedAvatar = false;
    if (photo) {
        const avatar = new Image();
        avatar.crossOrigin = 'anonymous';
        avatar.src = photo.currentSrc || photo.src;
        try {
            await avatar.decode();
            const scale = Math.min(680 / avatar.naturalWidth, 460 / avatar.naturalHeight);
            const width = avatar.naturalWidth * scale;
            const height = avatar.naturalHeight * scale;
            context.drawImage(avatar, (960 - width) / 2, 280 + (460 - height) / 2, width, height);
            usedAvatar = true;
        } catch {
            // Use the poster's compass when the photo is unavailable for export.
        }
    }
    context.fillStyle = '#46351c';
    if (!usedAvatar) {
        context.font = '220px Georgia, serif';
        context.fillText('✥', 480, 585);
    }
    context.font = 'bold 76px Georgia, serif';
    context.fillText(poster.querySelector('h3').textContent, 480, 855, 820);
    context.font = 'bold 54px Georgia, serif';
    context.fillText(poster.querySelector('strong').textContent, 480, 935, 820);
    context.font = '40px Georgia, serif';
    context.fillText(poster.querySelector('[data-rank]').textContent, 480, 1005, 820);
    context.font = 'bold 28px Georgia, serif';
    context.fillText('GRAND LINE ORACLE', 480, 1110);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
    if (!blob) throw new Error('Poster image unavailable');

    return { blob, usedAvatar };
}
