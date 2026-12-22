#!/usr/bin/env python3
"""Merge current application rules with the actual host's cPanel PHP configuration.
Never guesses a PHP provider/handler and never modifies the supplied server file.
"""
from pathlib import Path
import argparse,re
p=argparse.ArgumentParser(description=__doc__)
p.add_argument('server_file',type=Path,help='Download of the live .htaccess after choosing PHP in cPanel')
p.add_argument('output',type=Path,help='New merged file, outside the local project root')
a=p.parse_args();root=Path(__file__).resolve().parents[1]
if a.output.resolve() in (a.server_file.resolve(),(root/'.htaccess').resolve()):p.error('Input and local .htaccess must remain unchanged.')
server=a.server_file.read_text();blocks=re.findall(r'(?ms)^# (?:php|php_ini) -- BEGIN cPanel-generated[^\n]*\n.*?^# (?:php|php_ini) -- END cPanel-generated[^\n]*(?:\n|$)',server)
handler=[b for b in blocks if re.search(r'(?im)^\s*(?:AddHandler|SetHandler)\s+[^\n]*php',b)]
if not handler:p.error('No cPanel PHP handler found. First reapply PHP 8.3 in MultiPHP Manager and download .htaccess again; PHP-FPM hosts may require host support.')
versions=re.findall(r'(?:ea|alt)-php(\d{2})', '\n'.join(handler))
if not versions or any(int(v)<82 for v in versions):p.error('Server handler must already select supported PHP 8.2+. Reapply PHP 8.3 in cPanel.')
application=(root/'.htaccess').read_text();merged=application.rstrip()+'\n\n'+'\n'.join(blocks)
# Exclusive creation avoids accidentally destroying an older reviewed output.
with a.output.open('x') as f:f.write(merged)
print('Merged application rules and existing cPanel blocks: '+str(a.output))
print('Other custom rules from the server input were not copied; review those separately before upload.')
