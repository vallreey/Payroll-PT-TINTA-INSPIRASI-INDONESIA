import Alpine from 'alpinejs'
import { initializeProfilePhotoCropper } from './profile-photo-cropper'

// Jalankan Alpine
window.Alpine = Alpine
Alpine.start()
initializeProfilePhotoCropper()

const STORAGE_KEY = 'payroll_accessibility_settings'

const defaultSettings = {
    colorVision: 'normal',
    highContrast: false,
    largeText: false,
    screenReaderHelp: false,
    readableFont: false,
    textSpacing: false,
    underlineLinks: false,
    keyboardNavigation: false,
    reduceMotion: false,
}

let accessibilitySettings = { ...defaultSettings }

try {
    const savedSettings = JSON.parse(localStorage.getItem(STORAGE_KEY))
    if (savedSettings) {
        accessibilitySettings = {
            ...defaultSettings,
            ...savedSettings,
        }
    }
} catch (error) {
    console.warn('Pengaturan aksesibilitas tidak dapat dibaca.', error)
}

// Filter warna untuk simulasi buta warna
const colorFilters = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
colorFilters.setAttribute('aria-hidden', 'true')
colorFilters.style.position = 'absolute'
colorFilters.style.width = '0'
colorFilters.style.height = '0'

colorFilters.innerHTML = `
    <defs>
        <filter id="a11y-protanopia">
            <feColorMatrix type="matrix" values="
                0.567 0.433 0 0 0
                0.558 0.442 0 0 0
                0 0.242 0.758 0 0
                0 0 0 1 0
            "/>
        </filter>

        <filter id="a11y-deuteranopia">
            <feColorMatrix type="matrix" values="
                0.625 0.375 0 0 0
                0.700 0.300 0 0 0
                0 0.300 0.700 0 0
                0 0 0 1 0
            "/>
        </filter>

        <filter id="a11y-tritanopia">
            <feColorMatrix type="matrix" values="
                0.950 0.050 0 0 0
                0 0.433 0.567 0 0
                0 0.475 0.525 0 0
                0 0 0 1 0
            "/>
        </filter>
    </defs>
`

document.body.prepend(colorFilters)

// Area pengumuman untuk pembaca layar
const announcement = document.createElement('div')
announcement.setAttribute('aria-live', 'polite')
announcement.setAttribute('aria-atomic', 'true')
announcement.className = 'accessibility-announcement'
document.body.appendChild(announcement)

function announce(message) {
    announcement.textContent = ''
    window.setTimeout(() => {
        announcement.textContent = message
    }, 50)
}

// Terapkan semua pengaturan ke halaman
function applyAccessibilitySettings() {
    const root = document.documentElement

    root.dataset.colorVision = accessibilitySettings.colorVision

    root.classList.toggle('a11y-high-contrast', accessibilitySettings.highContrast)
    root.classList.toggle('a11y-large-text', accessibilitySettings.largeText)
    root.classList.toggle('a11y-screen-reader', accessibilitySettings.screenReaderHelp)
    root.classList.toggle('a11y-readable-font', accessibilitySettings.readableFont)
    root.classList.toggle('a11y-text-spacing', accessibilitySettings.textSpacing)
    root.classList.toggle('a11y-underline-links', accessibilitySettings.underlineLinks)
    root.classList.toggle('a11y-keyboard-navigation', accessibilitySettings.keyboardNavigation)
    root.classList.toggle('a11y-reduce-motion', accessibilitySettings.reduceMotion)
}

// Simpan pengaturan ke browser
function saveAccessibilitySettings() {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(accessibilitySettings))
    } catch (error) {
        console.warn('Pengaturan aksesibilitas gagal disimpan.', error)
    }

    applyAccessibilitySettings()
    syncAccessibilityMenuState()
}

// Pilih mode buta warna
function setColorVision(mode) {
    if (mode !== 'normal' && accessibilitySettings.colorVision === mode) {
        accessibilitySettings.colorVision = 'normal'
    } else {
        accessibilitySettings.colorVision = mode
    }

    saveAccessibilitySettings()

    const labels = {
        normal: 'Mode warna normal aktif.',
        protanopia: 'Mode Protanopia aktif.',
        deuteranopia: 'Mode Deuteranopia aktif.',
        tritanopia: 'Mode Tritanopia aktif.',
    }

    announce(labels[accessibilitySettings.colorVision])
}

// Aktif/nonaktifkan pengaturan
function toggleAccessibility(setting, label) {
    accessibilitySettings[setting] = !accessibilitySettings[setting]
    saveAccessibilitySettings()

    announce(
        `${label} ${accessibilitySettings[setting] ? 'diaktifkan' : 'dinonaktifkan'}.`
    )
}

// Reset seluruh pengaturan
function resetAccessibilitySettings() {
    accessibilitySettings = { ...defaultSettings }
    saveAccessibilitySettings()
    announce('Semua pengaturan aksesibilitas telah dikembalikan ke pengaturan awal.')
}

// Hubungkan tombol pada dropdown dengan fungsinya
document.addEventListener('click', function (event) {
    const resetButton = event.target.closest('.accessibility-reset')

    if (resetButton) {
        resetAccessibilitySettings()
        return
    }

    const optionButton = event.target.closest('.accessibility-option')

    if (!optionButton) return

    const option = optionButton.textContent.trim().toLowerCase()

    switch (option) {
        case 'protanopia':
            setColorVision('protanopia')
            break

        case 'deuteranopia':
            setColorVision('deuteranopia')
            break

        case 'tritanopia':
            setColorVision('tritanopia')
            break

        case 'normal / reset':
            setColorVision('normal')
            break

        case 'kontras tinggi':
            toggleAccessibility('highContrast', 'Kontras tinggi')
            break

        case 'perbesar tampilan':
            toggleAccessibility('largeText', 'Perbesar tampilan')
            break

        case 'bantuan pembaca layar':
            toggleAccessibility('screenReaderHelp', 'Bantuan pembaca layar')
            break

        case 'font mudah dibaca':
            toggleAccessibility('readableFont', 'Font mudah dibaca')
            break

        case 'jarak antar teks':
            toggleAccessibility('textSpacing', 'Jarak antar teks')
            break

        case 'garis bawah tautan':
            toggleAccessibility('underlineLinks', 'Garis bawah tautan')
            break

        case 'navigasi keyboard':
            toggleAccessibility('keyboardNavigation', 'Navigasi keyboard')
            break

        case 'kurangi animasi':
            toggleAccessibility('reduceMotion', 'Kurangi animasi')
            break
    }
})

// Terapkan pengaturan tersimpan ketika halaman dibuka
applyAccessibilitySettings()

// Perbarui tanda centang pada menu aksesibilitas

function syncAccessibilityMenuState() {
    const colorVisionOptions = {
        'protanopia': 'protanopia',
        'deuteranopia': 'deuteranopia',
        'tritanopia': 'tritanopia',
    }

    const toggleOptions = {
        'kontras tinggi': 'highContrast',
        'perbesar tampilan': 'largeText',
        'bantuan pembaca layar': 'screenReaderHelp',
        'font mudah dibaca': 'readableFont',
        'jarak antar teks': 'textSpacing',
        'garis bawah tautan': 'underlineLinks',
        'navigasi keyboard': 'keyboardNavigation',
        'kurangi animasi': 'reduceMotion',
    }

    document.querySelectorAll('.accessibility-option').forEach(button => {
        const option = button.textContent.trim().toLowerCase()

        let isActive = false

        if (colorVisionOptions[option]) {
            isActive = accessibilitySettings.colorVision === colorVisionOptions[option]
        } else if (toggleOptions[option]) {
            isActive = accessibilitySettings[toggleOptions[option]]
        }

        button.classList.toggle('is-active', isActive)
        button.setAttribute('aria-pressed', String(isActive))
    })
}
