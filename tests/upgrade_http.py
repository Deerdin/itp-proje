#!/usr/bin/env python3
"""Test upgrade.php against a disposable old-schema localhost database."""
import sys,re,http.cookiejar
from urllib import request,parse,error
BASE=sys.argv[1].rstrip('/')
if parse.urlparse(BASE).hostname not in ('localhost','127.0.0.1','::1'):raise SystemExit('Local test server required.')
opener=request.build_opener(request.HTTPCookieProcessor(http.cookiejar.CookieJar()));checks=0
def req(path,data=None):
 if data is not None:data=parse.urlencode(data).encode()
 try:
  with opener.open(request.Request(BASE+path,data=data)) as r:return r.status,r.read().decode(),r.url
 except error.HTTPError as r:return r.code,r.read().decode(),r.url
def csrf(path):return re.search(r'name="csrf" value="([a-f0-9]+)"',req(path)[1])[1]
def check(value,label):
 global checks
 if not value:raise AssertionError(label)
 checks+=1;print('PASS:',label)
check(req('/')[0]==503,'Eski şemada kontrollü bakım yanıtı')
check(req('/api.php')[0]==503,'Eski şemada API kontrollü bakım yanıtı')
check(req('/upgrade.php')[0]==200,'Güncelleme formu eski şemada açılır')
check('Güvenlik doğrulaması' in req('/upgrade.php',{'csrf':'invalid','email':'yonetici@kvkk.test','password':'KvkkDemo!2026'})[1],'Güncelleme CSRF kontrolü')
check('hatalı' in req('/upgrade.php',{'csrf':csrf('/upgrade.php'),'email':'kullanici@kvkk.test','password':'KvkkDemo!2026'})[1],'Standart kullanıcı güncelleme yapamaz')
check(req('/')[0]==503,'Yetkisiz deneme şemayı değiştirmez')
check('Güncelleme tamamlandı' in req('/upgrade.php',{'csrf':csrf('/upgrade.php'),'email':'yonetici@kvkk.test','password':'KvkkDemo!2026'})[1],'Mevcut yönetici şemayı yükseltir')
check(req('/upgrade.php')[0]==404,'Yükseltme ekranı tamamlanınca kapanır')
check(req('/')[0]==200,'Yükseltme sonrası ana sayfa açılır')
req('/index.php?page=auth',{'csrf':csrf('/index.php?page=auth'),'action':'login','email':'kullanici@kvkk.test','password':'KvkkDemo!2026'})
check('Örnek Mağaza' in req('/index.php?page=history')[1],'Mevcut belgeler yükseltme sonrası korunur')
check(req('/api.php?id=1')[0]==200,'Eski belge sahibi raporu okuyabilir')
req('/index.php?page=analyze',{'csrf':csrf('/index.php?page=analyze'),'action':'logout'})
req('/index.php?page=auth',{'csrf':csrf('/index.php?page=auth'),'action':'login','email':'uzman@kvkk.test','password':'KvkkDemo!2026'})
check(req('/api.php?id=1')[0]==404,'Eski belgeler uzmana varsayılan olarak kapalıdır')
print(f'\n{checks} yükseltme HTTP kontrolü başarılı.')
