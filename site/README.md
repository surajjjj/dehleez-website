# Dehleez: website + admin panel

React (website aur admin) + PHP 8.1+ API. Database: SQLite, apne aap banta hai. Kisi aur Auxora product se connected nahi hai.

## CloudPanel par lagana

1. DNS: subdomain ka A record server IP par.
2. CloudPanel > Add Site > PHP Site. PHP 8.3. Root Directory: `<domain>/site/public`
3. Zip ko `htdocs/<domain>/` mein upload karke extract karo. `site` folder ban jayega.
4. Site > PHP Settings: `upload_max_filesize` 64M, `post_max_size` 70M, `memory_limit` 768M.
5. SSL/TLS > Let's Encrypt certificate.
6. `https://<domain>/admin` kholo. Setup code `site/storage/setup-code.txt` mein milega. Owner ka naam, email aur password khud daalo.

`storage` aur `public/uploads` par site user ko write permission chahiye.

## Pehle din admin mein

1. Settings > Business: naam, phone, WhatsApp, address
2. Settings > Logo and colours
3. Settings > Email account: SMTP bharo, Save, phir Send test email
4. Settings > Visit times: din, time, chhutti
5. Properties: asli property aur photos daalo
6. Settings > Backup and samples > Remove sample data
7. Settings > Google and tracking > "Hide the website from Google" OFF karo (shuru mein ON hai, taaki sample data Google par na aaye)
8. Website: sample photos aur text badlo, Privacy aur Terms wakil se check karao

## 3D plot

- Properties > property > 3D plot > "Show 3D on the website" on karo
- Plot ke corners kheench ke asli shape banao, "Match the listed size" dabao
- Slope, river side, road side, hills, forest set karo, Save. Cover picture apne aap banegi
- Ghar andar se sajana: "Open full screen, decorate houses" > Inside > Decorate. Upar right mein tick dabao, phir property Save karo. Yahi layout visitor ko pehle dikhega
- Drone scan: GLB file, bina compression (Draco/Meshopt off), size PHP upload limit ke andar
- 360 photo: 2:1 wali equirectangular JPG, 4096 px ya badi
- Rough building cost dikhana ho to Settings > Types and filters > Building cost per sq ft

## Purane version se update

`app`, `public/assets`, `public/media`, `public/index.php`, `ui` replace karo. `storage` aur `public/uploads` ko mat chhedo. Database khud update hota hai.

## Domain final hone par

DNS + CloudPanel mein naya domain, SSL, phir Settings > Google and tracking > Website address badlo.

## Backup

`site/storage` aur `site/public/uploads` dono folder. `storage/app.key` ke bina saved SMTP password nahi khulega.

## MySQL (optional, abhi test nahi hua)

Pehli baar kholne se pehle `storage/config.php`:

    <?php return ['db_host' => '127.0.0.1', 'db_name' => '...', 'db_user' => '...', 'db_pass' => '...'];

## Code

- `ui/` React source, `build.sh` se build (`npm install react react-dom react-icons esbuild`)
- `app/` PHP: `core.php` data, `api.php` API aur access, `mail.php` SMTP, `page.php` Google ke liye page
- Fonts: Cardo, DM Sans (OFL, licence `public/assets` mein)
