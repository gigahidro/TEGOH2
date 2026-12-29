export const TEGOH_CONTACT = {
    phoneRaw: '088228861575',
    phoneDisplay: '0882-2886-1575',
    whatsappNumber: '6288228861575',
    email: 'tegohedu@gmail.com',
    instagramHandle: '@tegoh.id',
    instagramUrl: 'https://www.instagram.com/tegoh.id/',
    websiteDomain: 'tegoh.id',
    websiteUrl: 'https://tegoh.id',
    location: 'Surakarta (Soloraya), Jawa Tengah',
};

export function getTegohWhatsappUrl(
    message = 'Halo Admin TEGOH, saya membutuhkan bantuan terkait layanan bimbingan belajar.',
) {
    return `https://wa.me/${TEGOH_CONTACT.whatsappNumber}?text=${encodeURIComponent(message)}`;
}
