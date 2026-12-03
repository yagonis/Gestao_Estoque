from pathlib import Path
from itertools import product
from math import atan2, cos, sin
from PIL import Image, ImageDraw, ImageFont
from reportlab.pdfgen import canvas

OUT = Path(__file__).resolve().parent
T = {}
for letter in 'ab':
    T['q0', letter] = ('q1'+letter, 'U', 'D')
    for symbol in 'ab':
        T['q1'+letter, symbol] = ('q1'+letter, symbol, 'D')
    T['q1'+letter, 'U'] = ('q2'+letter, 'U', 'E')
    T['q2'+letter, letter] = ('q3', 'U', 'E')
    T['q3', letter] = ('q3', letter, 'E')
T['q2a', 'U'] = ('qf', 'U', 'D')
T['q3', 'U'] = ('q0', 'U', 'D')

def accepts(word):
    tape = dict(enumerate('<'+word))
    q, head = 'q0', 1
    for _ in range(10000):
        if q == 'qf':
            return True
        rule = T.get((q, tape.get(head, 'U')))
        if rule is None:
            return False
        q, tape[head], move = rule
        head += 1 if move == 'D' else -1
        assert head >= 0
    raise AssertionError('Não parou')

count = 0
for n in range(13):
    for letters in product('ab', repeat=n):
        word = ''.join(letters)
        expected = n % 2 == 1 and word[n//2] == 'a' and word == word[::-1]
        assert accepts(word) == expected, repr(word)
        count += 1
print(f'{count} palavras verificadas: todos os resultados corretos.')

S = 2
im = Image.new('RGB', (1660*S, 1190*S), 'white')
d = ImageDraw.Draw(im)
ink, blue, green = '#172b43', '#2864ae', '#13785b'
def font(size, bold=False):
    return ImageFont.truetype('C:/Windows/Fonts/arial'+('bd' if bold else '')+'.ttf', size*S)
def text(x,y,value,size=27,fill=ink,bold=False,anchor='mm'):
    d.text((x*S,y*S),value,font=font(size,bold),fill=fill,anchor=anchor)
def line(points,fill=ink,width=3):
    d.line([(x*S,y*S) for x,y in points],fill=fill,width=width*S,joint='curve')
def arrow(points):
    line(points)
    (x0,y0),(x,y)=points[-2:]
    a=atan2(y-y0,x-x0)
    d.polygon([(x*S,y*S),((x-15*cos(a-.4))*S,(y-15*sin(a-.4))*S),
               ((x-15*cos(a+.4))*S,(y-15*sin(a+.4))*S)],fill=ink)
def label(x,y,value):
    box=d.textbbox((x*S,y*S),value,font=font(27),anchor='mm')
    d.rectangle((box[0]-8*S,box[1]-6*S,box[2]+8*S,box[3]+6*S),fill='white')
    text(x,y,value)
def node(x,y,name,final=False):
    color=green if final else blue
    r=47
    d.ellipse(((x-r)*S,(y-r)*S,(x+r)*S,(y+r)*S),fill='#edf7f4' if final else '#edf3fc',outline=color,width=3*S)
    if final:
        d.ellipse(((x-r+7)*S,(y-r+7)*S,(x+r-7)*S,(y+r-7)*S),outline=color,width=2*S)
    text(x,y,name,30,color,True)

text(65,55,'Máquina de Turing: wawᴿ',40,bold=True,anchor='lm')
text(65,110,'L = { wawᴿ | w pertence a {a, b}* }',32,anchor='lm')
text(65,155,'Palíndromos de comprimento ímpar com a letra a no centro.',27,anchor='lm')

P={'q0':(190,560),'q1a':(570,380),'q2a':(970,380),
   'q1b':(570,800),'q2b':(970,800),'q3':(1350,660),'qf':(1350,280)}
arrow([(65,560),(143,560)])
text(90,525,'início',23)
arrow([(232,540),(528,400)]); label(375,450,'a/U D')
arrow([(617,380),(923,380)]); label(770,355,'U/U E')
arrow([(1005,412),(1314,628)]); label(1170,512,'a/U E')
arrow([(1015,368),(1305,292)]); label(1150,307,'U/U D')
arrow([(230,586),(530,774)]); label(375,705,'b/U D')
arrow([(617,800),(923,800)]); label(770,775,'U/U E')
arrow([(1014,784),(1306,676)]); label(1170,756,'b/U E')
arrow([(1350,707),(1350,1000),(80,1000),(80,605),(160,596)])
label(780,1000,'U/U D  •  reinicia a comparação')
arrow([(546,340),(526,285),(614,285),(594,340)])
text(570,246,'a/a D ; b/b D',26)
arrow([(546,840),(526,895),(614,895),(594,840)])
text(570,935,'a/a D ; b/b D',26)
arrow([(1390,636),(1460,610),(1460,710),(1390,684)])
text(1548,643,'a/a E',25)
text(1548,681,'b/b E',25)
for name,(x,y) in P.items():
    node(x,y,name,name=='qf')
text(1350,350,'aceita',25,green,True)
line([(65,1050),(1595,1050)],'#d7e0eb',2)
text(65,1085,'Rótulo: lido/escrito movimento  |  U = branco  |  D = direita  |  E = esquerda',25,anchor='lm')
text(65,1125,'Início no primeiro símbolo da entrada. Transição ausente: para e rejeita.',25,anchor='lm')
text(65,1165,'Em q2a, ler U indica que o último a apagado era o único símbolo restante.',25,anchor='lm')
im.save(OUT/'diagrama-wawR.png')
c=canvas.Canvas(str(OUT/'diagrama-wawR.pdf'),pagesize=(996,714))
c.setTitle('Máquina de Turing para waw^R')
c.drawImage(str(OUT/'diagrama-wawR.png'),0,0,width=996,height=714)
c.showPage(); c.save()
