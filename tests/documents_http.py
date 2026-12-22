#!/usr/bin/env python3
"""Disposable localhost integration tests for import, PDF data and versions."""
import sys,json,re,http.cookiejar,io,zipfile,time
from urllib import request,parse,error
BASE=sys.argv[1].rstrip('/')
if parse.urlparse(BASE).hostname not in ('localhost','127.0.0.1','::1'):raise SystemExit('Local disposable test server required.')
checks=0
class Client:
 def __init__(self):self.opener=request.build_opener(request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def req(self,path='/',data=None,headers=None,method=None):
  if isinstance(data,dict):data=parse.urlencode(data).encode()
  try:
   with self.opener.open(request.Request(BASE+path,data=data,headers=headers or {},method=method)) as r:return r.status,r.read().decode(),r.headers,r.url
  except error.HTTPError as r:return r.code,r.read().decode(),r.headers,r.url
 def token(self,path='/index.php?page=auth'):
  return re.search(r'name="csrf" value="([a-f0-9]+)"',self.req(path)[1])[1]
 def login(self,email):return self.req('/index.php?page=auth',{'csrf':self.token(),'action':'login','email':email,'password':'KvkkDemo!2026'})
 def upload(self,name,content,token=None):
  boundary='verilex'+str(time.time_ns())
  body=('Please ignore this preamble\r\n--'+boundary+'\r\nContent-Disposition: form-data; name="document"; filename="'+name+'"\r\nContent-Type: application/octet-stream\r\n\r\n').encode()+content+('\r\n--'+boundary+'--\r\n').encode()
  return self.req('/import.php',body,{'Content-Type':'multipart/form-data; boundary='+boundary,'X-CSRF-Token':token if token is not None else self.token('/index.php?page=analyze')})
def check(ok,label):
 global checks
 if not ok:raise AssertionError(label)
 checks+=1;print('PASS:',label)
def word(xml):
 out=io.BytesIO()
 with zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as z:z.writestr('[Content_Types].xml','<Types/>');z.writestr('word/document.xml',xml)
 return out.getvalue()
text='Veri sorumlusu Kurgusal Deneme Anonim Şirketidir. Kişisel veriler sipariş ve teslimat amacıyla işlenir. Veriler web sitesi formundan elektronik olarak toplanır.'
xml='<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'+text+'</w:t></w:r></w:p></w:body></w:document>'
guest=Client();stranger=Client();owner=Client();expert=Client()
check(guest.req('/import.php')[0]==405,'Belge okuma yalnızca POST kabul eder')
check(guest.upload('ornek.txt',text.encode(),'invalid')[0]==403,'Belge okuma CSRF gerektirir')
result=guest.upload('ornek.docx',word(xml))
check(result[0]==200 and json.loads(result[1])['content']==text,'DOCX HTTP üzerinden Türkçe okunur')
check(guest.upload('ornek.txt',text.encode())[0]==200,'TXT HTTP üzerinden okunur')
check(guest.upload('bad.docx',word('<!DOCTYPE x [<!ENTITY bad SYSTEM "file:///private/missing">]>'+xml))[0]==422,'HTTP XML dış varlık engeli')
check(guest.upload('bad.txt',b'abc\x00binary')[0]==422,'İkili metin HTTP üzerinden reddedilir')
check(guest.upload('long.txt',b'a'*100001)[0]==422,'HTTP metin uzunluğu sınırı')
check(guest.req('/report-data.php?guest=1')[0]==404,'Analiz öncesinde PDF verisi yok')
first=guest.req('/index.php?page=analyze',{'csrf':guest.token('/'),'action':'analyze','title':'Yüklemeden sonraki analiz','content':text,'sector':'Teknoloji'})
check('guest=1' in first[3],'Belge okumak misafir analiz hakkını tüketmez')
pdf=guest.req('/report-data.php?guest=1')
check(pdf[0]==200 and json.loads(pdf[1])['content']==text,'Misafir kendi PDF rapor verisini alır')
check(stranger.req('/report-data.php?guest=1')[0]==404,'Başka oturum misafir PDF metnini alamaz')
check(stranger.req('/report-data.php?id=1')[0]==401,'Kayıtlı PDF raporu giriş gerektirir')
check(guest.req('/report-data.php?guest=1',b'',method='POST')[0]==405,'PDF verisi uç noktası yazma kabul etmez')
owner.login('kullanici@kvkk.test');expert.login('uzman@kvkk.test')
headers={'X-CSRF-Token':owner.token('/'),'Content-Type':'application/json'}
created=owner.req('/api.php',json.dumps({'title':'Sürüm testi','content':text,'sector':'Teknoloji'}).encode(),headers)
check(created[0]==201,'Sürüm testi için yeni belge oluşturulur');aid=json.loads(created[1])['id']
check(expert.req('/report-data.php?id='+str(aid))[0]==404,'Atanmayan uzman PDF metnini alamaz')
check('name="parent_id" value="'+str(aid)+'"' in owner.req('/index.php?page=analyze&revise='+str(aid))[1],'Yeni sürüm formu önceki rapora bağlanır')
check(expert.req('/index.php?page=analyze&revise='+str(aid))[0]==404,'Uzman yetkisi başkasının sürümünü değiştirmez')
revision=owner.req('/api.php',json.dumps({'title':'Güncel sürüm','content':text+' İletişim bilgisi güncellendi.','sector':'Teknoloji','parent_id':aid}).encode(),headers)
check(revision[0]==201,'API tamsayı önceki rapor kimliğiyle sürüm oluşturur');bid=json.loads(revision[1])['id']
newdata=json.loads(owner.req('/report-data.php?id='+str(bid))[1]);olddata=json.loads(owner.req('/report-data.php?id='+str(aid))[1])
check(newdata['version']['version_no']==2 and olddata['version']['version_no']==1,'Eski ve yeni sürüm ayrı rapor verisi taşır')
check('İletişim bilgisi güncellendi.' not in olddata['content'],'Eski metin yeni sürüm oluşturulunca değişmez')
report=owner.req('/index.php?page=report&id='+str(bid))[1]
check('Belge sürümleri' in report and 'PDF indir' in report and 'Yeni sürüm oluştur' in report,'Rapor sürüm ve PDF araçlarını gösterir')
comparison=owner.req('/index.php?page=history&left='+str(aid)+'&right='+str(bid))[1]
check('İletişim bilgisi güncellendi.' in comparison,'Sürüm karşılaştırması metin farkını gösterir')
owner.req('/index.php?page=report&id='+str(aid),{'csrf':owner.token('/'),'action':'delete','id':aid})
check(owner.req('/report-data.php?id='+str(bid))[0]==200,'İlk sürümü silmek yeni sürümün PDF raporunu bozmaz')
owner.req('/index.php?page=report&id='+str(bid),{'csrf':owner.token('/'),'action':'delete','id':bid})
check(owner.req('/report-data.php?id='+str(bid))[0]==404,'Silinen rapor PDF verisine kapalıdır')
print(f'\n{checks} belge HTTP kontrolü başarılı.')
