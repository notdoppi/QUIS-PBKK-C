import argparse
import json
import shutil
import subprocess
import tempfile
from pathlib import Path
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parent.parent


def package_azure(workspace):
    backend = workspace / 'backend'
    backend.mkdir()
    paths = subprocess.check_output(
        ['git', 'ls-files', '-z', '--', 'app', 'public', 'writable', 'composer.json',
         'composer.lock', 'default.conf', 'spark', 'startup.sh'], cwd=ROOT,
    ).decode().split('\0')
    paths.append('app/Services/LocksDatabaseRows.php')

    for name in set(paths) - {''}:
        destination = backend / name
        destination.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(ROOT / name, destination)

    startup = backend / 'startup.sh'
    startup.write_bytes(startup.read_bytes().replace(b'\r\n', b'\n'))

    if (ROOT / 'vendor').is_dir():
        shutil.copytree(ROOT / 'vendor', backend / 'vendor')
    composer = shutil.which('composer')
    if not composer:
        raise SystemExit('Composer is required to package the Azure backend.')
    subprocess.run(
        [composer, 'install', '--no-dev', '--prefer-dist', '--no-interaction', '--no-progress'],
        cwd=backend, check=True,
    )
    return shutil.make_archive(str(workspace / 'tiketin-azure'), 'zip', backend)


def package_vercel(workspace, origin):
    frontend = workspace / 'vercel'
    public = frontend / 'public'
    shutil.copytree(ROOT / 'public' / 'assets', public / 'assets')
    for name in ('favicon.ico', 'robots.txt'):
        shutil.copyfile(ROOT / 'public' / name, public / name)

    config = {
        '$schema': 'https://openapi.vercel.sh/vercel.json',
        'framework': None,
        'outputDirectory': 'public',
        'rewrites': [
            {'source': '/', 'destination': origin + '/'},
            {'source': '/:path*', 'destination': origin + '/:path*'},
        ],
    }
    (frontend / 'vercel.json').write_text(json.dumps(config, indent=2) + '\n', encoding='utf-8')
    return shutil.make_archive(str(workspace / 'tiketin-vercel'), 'zip', frontend)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('azure_origin')
    parser.add_argument('--output', type=Path, default=ROOT.parent)
    args = parser.parse_args()
    origin = urlsplit(args.azure_origin)
    if (origin.scheme != 'https' or not (origin.hostname or '').endswith('.azurewebsites.net')
            or origin.netloc != origin.hostname or origin.path not in ('', '/')
            or origin.query or origin.fragment):
        parser.error('azure_origin must be the HTTPS root URL of the Azure App Service.')

    args.output.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=args.output) as staging:
        workspace = Path(staging)
        packages = [package_azure(workspace), package_vercel(workspace, args.azure_origin.rstrip('/'))]
        for package in packages:
            archive = Path(package)
            destination = args.output / archive.name
            shutil.copyfile(archive, destination)
            print(destination.resolve())


if __name__ == '__main__':
    main()
