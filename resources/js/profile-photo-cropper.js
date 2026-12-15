export function initializeProfilePhotoCropper() {
    const fileInput = document.getElementById('foto_profil')
    const dialog = document.getElementById('foto-profil-crop-dialog')
    const cropImage = document.getElementById('foto-profil-crop-image')
    const cropViewport = document.getElementById('foto-profil-crop-viewport')
    const zoomInput = document.getElementById('profile-photo-zoom')
    const applyButton = document.getElementById('foto-profil-crop-apply')
    const cancelButton = document.getElementById('foto-profil-crop-cancel')
    const cropError = document.getElementById('foto-profil-crop-error')
    const uploadError = document.getElementById('foto-profil-upload-error')
    const previewImage = document.getElementById('foto-profil-preview')
    const previewPlaceholder = document.getElementById('foto-profil-placeholder')

    if (
        !(fileInput instanceof HTMLInputElement)
        || !(dialog instanceof HTMLDialogElement)
        || !(cropImage instanceof HTMLImageElement)
        || !(cropViewport instanceof HTMLElement)
        || !(zoomInput instanceof HTMLInputElement)
        || !(applyButton instanceof HTMLButtonElement)
        || !(cancelButton instanceof HTMLButtonElement)
        || !(cropError instanceof HTMLElement)
        || !(uploadError instanceof HTMLElement)
        || !(previewImage instanceof HTMLImageElement)
        || !(previewPlaceholder instanceof HTMLElement)
    ) {
        return
    }

    let committedFile = null
    let sourceUrl = null
    let previewUrl = null
    let naturalWidth = 0
    let naturalHeight = 0
    let renderedWidth = 0
    let renderedHeight = 0
    let imageLeft = 0
    let imageTop = 0
    let dragging = false
    let pointerX = 0
    let pointerY = 0

    function showError(message) {
        const target = dialog.open ? cropError : uploadError
        target.textContent = message
        target.classList.remove('hidden')
    }

    function clearError() {
        for (const errorElement of [cropError, uploadError]) {
            errorElement.textContent = ''
            errorElement.classList.add('hidden')
        }
    }

    function restoreInput() {
        if (typeof DataTransfer === 'undefined') {
            if (!committedFile) {
                fileInput.value = ''
            }
            return
        }

        const transfer = new DataTransfer()
        if (committedFile) {
            transfer.items.add(committedFile)
        }
        fileInput.files = transfer.files
    }

    function setPreview(file) {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl)
        }

        previewUrl = URL.createObjectURL(file)
        previewImage.src = previewUrl
        previewImage.classList.remove('hidden')
        previewPlaceholder.classList.add('hidden')
    }

    function drawImageAt(left, top) {
        const viewportWidth = cropViewport.clientWidth
        const viewportHeight = cropViewport.clientHeight

        imageLeft = Math.min(0, Math.max(viewportWidth - renderedWidth, left))
        imageTop = Math.min(0, Math.max(viewportHeight - renderedHeight, top))
        cropImage.style.width = `${renderedWidth}px`
        cropImage.style.height = `${renderedHeight}px`
        cropImage.style.left = `${imageLeft}px`
        cropImage.style.top = `${imageTop}px`
    }

    function renderImage(centerX, centerY) {
        const viewportWidth = cropViewport.clientWidth
        const viewportHeight = cropViewport.clientHeight
        const scale = Math.max(viewportWidth / naturalWidth, viewportHeight / naturalHeight)
            * Number(zoomInput.value)

        renderedWidth = naturalWidth * scale
        renderedHeight = naturalHeight * scale
        drawImageAt(centerX - renderedWidth / 2, centerY - renderedHeight / 2)
    }

    function closeAndRestoreInput() {
        if (dialog.returnValue !== 'apply') {
            restoreInput()
        }

        if (sourceUrl) {
            URL.revokeObjectURL(sourceUrl)
            sourceUrl = null
        }

        cropImage.removeAttribute('src')
    }

    fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0]
        if (!file) {
            return
        }

        clearError()

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            showError('Gunakan foto JPG, PNG, atau WEBP.')
            restoreInput()
            return
        }

        if (file.size > 2 * 1024 * 1024) {
            showError('Ukuran foto maksimal 2 MB.')
            restoreInput()
            return
        }

        if (typeof DataTransfer === 'undefined') {
            committedFile = file
            setPreview(file)
            showError('Browser ini tidak mendukung crop. Foto tetap dipilih dan bisa disimpan tanpa crop.')
            return
        }

        sourceUrl = URL.createObjectURL(file)
        cropImage.onload = () => {
            naturalWidth = cropImage.naturalWidth
            naturalHeight = cropImage.naturalHeight
            if (!naturalWidth || !naturalHeight) {
                showError('Foto tidak dapat dibaca. Silakan pilih gambar lain.')
                restoreInput()
                URL.revokeObjectURL(sourceUrl)
                sourceUrl = null
                return
            }

            zoomInput.value = '1'
            dialog.returnValue = ''
            dialog.showModal()
            requestAnimationFrame(() => {
                if (dialog.open) {
                    renderImage(cropViewport.clientWidth / 2, cropViewport.clientHeight / 2)
                }
            })
        }
        cropImage.onerror = () => {
            showError('Foto tidak dapat dibuka. Gunakan gambar JPG, PNG, atau WEBP.')
            restoreInput()
            URL.revokeObjectURL(sourceUrl)
            sourceUrl = null
        }
        cropImage.src = sourceUrl
    })

    zoomInput.addEventListener('input', () => {
        renderImage(imageLeft + renderedWidth / 2, imageTop + renderedHeight / 2)
    })

    cropViewport.addEventListener('pointerdown', event => {
        if (event.button !== 0) {
            return
        }

        dragging = true
        pointerX = event.clientX
        pointerY = event.clientY
        cropViewport.setPointerCapture(event.pointerId)
    })

    cropViewport.addEventListener('pointermove', event => {
        if (!dragging) {
            return
        }

        const deltaX = event.clientX - pointerX
        const deltaY = event.clientY - pointerY
        pointerX = event.clientX
        pointerY = event.clientY
        drawImageAt(imageLeft + deltaX, imageTop + deltaY)
    })

    cropViewport.addEventListener('pointerup', () => {
        dragging = false
    })
    cropViewport.addEventListener('pointercancel', () => {
        dragging = false
    })
    cropViewport.addEventListener('keydown', event => {
        const step = event.shiftKey ? 1 : 10
        const offsets = {
            ArrowUp: [0, step],
            ArrowDown: [0, -step],
            ArrowLeft: [step, 0],
            ArrowRight: [-step, 0],
        }
        const offset = offsets[event.key]
        if (!offset) {
            return
        }

        event.preventDefault()
        drawImageAt(imageLeft + offset[0], imageTop + offset[1])
    })

    cancelButton.addEventListener('click', () => dialog.close('cancel'))
    dialog.addEventListener('close', closeAndRestoreInput)

    applyButton.addEventListener('click', async () => {
        const canvas = document.createElement('canvas')
        canvas.width = 512
        canvas.height = 512
        const context = canvas.getContext('2d')

        if (!context) {
            showError('Foto tidak dapat diproses. Silakan coba lagi.')
            return
        }

        applyButton.disabled = true

        try {
            const sourceX = (-imageLeft / renderedWidth) * naturalWidth
            const sourceY = (-imageTop / renderedHeight) * naturalHeight
            const sourceWidth = (cropViewport.clientWidth / renderedWidth) * naturalWidth
            const sourceHeight = (cropViewport.clientHeight / renderedHeight) * naturalHeight

            context.drawImage(
                cropImage,
                sourceX,
                sourceY,
                sourceWidth,
                sourceHeight,
                0,
                0,
                canvas.width,
                canvas.height,
            )

            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9))
            if (!blob) {
                showError('Foto tidak dapat diproses. Silakan coba lagi.')
                return
            }

            const croppedFile = new File([blob], 'foto-profil.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now(),
            })
            const transfer = new DataTransfer()
            transfer.items.add(croppedFile)
            fileInput.files = transfer.files
            committedFile = croppedFile
            setPreview(croppedFile)
            clearError()
            dialog.close('apply')
        } catch (error) {
            console.error('Foto profil gagal diproses.', error)
            showError('Foto tidak dapat diproses. Silakan coba lagi.')
        } finally {
            applyButton.disabled = false
        }
    })

    window.addEventListener('resize', () => {
        if (!dialog.open || !naturalWidth || !naturalHeight) {
            return
        }

        renderImage(imageLeft + renderedWidth / 2, imageTop + renderedHeight / 2)
    })

    window.addEventListener('pagehide', () => {
        if (sourceUrl) {
            URL.revokeObjectURL(sourceUrl)
        }
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl)
        }
    }, { once: true })
}
