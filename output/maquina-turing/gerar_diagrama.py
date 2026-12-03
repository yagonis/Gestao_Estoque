from pathlib import Path
from itertools import product
from math import atan2, cos, sin, pi
import json
from PIL import Image, ImageDraw, ImageFont
from reportlab.pdfgen import canvas

OUT = Path(__file__).resolve().parent
B = 'U'
transitions = {}
def add(q, symbol, dest, write, move):
    transitions[(q, symbol)] = (dest, write, move)
add('q0', 'a', 'q1', B, 'D')
for s in 'ab':
    add('q1', s, 'q1', s, 'D')
    add('q3', s, 'q3', s, 'E')
add('q1', B, 'q2', B, 'E')
add('q2', 'b', 'q3', B, 'E')
add('q3', B, 'q4', B, 'D')
add('q4', B, 'qf', B, 'D')
for s in 'ab':
    add('q4', s, 'q5'+s, B, 'D')
    for t in 'ab':
        add('q5'+s, t, 'q5'+s, t, 'D')
    add('q5'+s, B, 'q6'+s, B, 'E')
    add('q6'+s, s, 'q3', B, 'E')

def accepts(word):
    tape = dict(enumerate('<'+word))
    q, head = 'q0', 1
    for _ in range(10000):
        if q == 'qf':
            return True
        rule = transitions.get((q, tape.get(head, B)))
        if rule is None:
            return False
        q, tape[head], move = rule
        head += 1 if move == 'D' else -1
        assert head >= 0
    raise AssertionError('Machine did not halt')

count = 0
for n in range(13):
    for letters in product('ab', repeat=n):
        word = ''.join(letters)
        middle = word[1:-1]
        expected = (len(word) >= 2 and word[0] == 'a' and word[-1] == 'b'
                    and len(middle) % 2 == 0 and middle == middle[::-1])
        assert accepts(word) == expected, word
        count += 1
print(f'Verificadas {count} entradas de comprimento 0 a 12: todas corretas.')

S = 2
im = Image.new('RGB', (1700*S, 1320*S), '#ffffff')
d = ImageDraw.Draw(im)
ink, blue, green = '#172b43', '#2864ae', '#13785b'
def font(size, bold=False):
    return ImageFont.truetype('C:/Windows/Fonts/arial'+('bd' if bold else '')+'.ttf', size*S)
def text(x,y,value,size=26,fill=ink,bold=False,anchor='mm'):
    d.text((x*S,y*S),value,font=font(size,bold),fill=fill,anchor=anchor)
def line(points,fill=ink,width=3):
    d.line([(x*S,y*S) for x,y in points],fill=fill,width=width*S,joint='curve')
def arrow(points,fill=ink):
    line(points,fill)
    (x0,y0),(x,y)=points[-2:]
    a=atan2(y-y0,x-x0)
    d.polygon([(x*S,y*S),((x-15*cos(a-.4))*S,(y-15*sin(a-.4))*S),
               ((x-15*cos(a+.4))*S,(y-15*sin(a+.4))*S)],fill=fill)
def label(x,y,value):
    box=d.textbbox((x*S,y*S),value,font=font(27),anchor='mm')
    d.rectangle((box[0]-9*S,box[1]-6*S,box[2]+9*S,box[3]+6*S),fill='white')
    text(x,y,value,27)
def node(x,y,name,final=False):
    color=green if final else blue
    r=45
    d.ellipse(((x-r)*S,(y-r)*S,(x+r)*S,(y+r)*S),fill='#edf7f4' if final else '#edf3fc',outline=color,width=3*S)
    if final:
        d.ellipse(((x-r+7)*S,(y-r+7)*S,(x+r-7)*S,(y+r-7)*S),outline=color,width=2*S)
    text(x,y,name,30,color,True)
def loop(x,y,direction,labels):
    if direction == 'up':
        arrow([(x-24,y-38),(x-44,y-93),(x+44,y-93),(x+24,y-38)])
        text(x,y-125,labels[0],25)
        text(x,y-155,labels[1],25)
    elif direction == 'down':
        arrow([(x-24,y+38),(x-44,y+93),(x+44,y+93),(x+24,y+38)])
        text(x,y+125,labels[0],25)
        text(x,y+155,labels[1],25)
    else:
        arrow([(x+38,y-24),(x+110,y-50),(x+110,y+50),(x+38,y+24)])
        text(x+180,y-18,labels[0],25)
        text(x+180,y+18,labels[1],25)

text(70,55,'Máquina de Turing determinística',40,bold=True,anchor='lm')
text(70,108,'L = { awwᴿb | w pertence a {a, b}* }',33,anchor='lm')
text(70,151,'Um a inicial, um b final e um palíndromo de tamanho par entre eles.',25,anchor='lm')

P={'q0':(190,340),'q1':(570,340),'q2':(990,340),'q3':(1390,640),
   'q4':(190,650),'q5a':(570,600),'q6a':(990,600),
   'q5b':(570,890),'q6b':(990,890),'qf':(190,920)}
arrow([(70,340),(145,340)])
text(95,310,'início',22)
arrow([(235,340),(525,340)]); label(380,320,'a/U D')
arrow([(615,340),(945,340)]); label(780,320,'U/U E')
arrow([(1035,340),(1390,340),(1390,595)]); label(1390,445,'b/U E')
arrow([(234,644),(526,606)]); label(380,603,'a/U D')
arrow([(615,600),(945,600)]); label(780,579,'U/U E')
arrow([(1035,604),(1345,636)]); label(1190,599,'a/U E')
arrow([(228,676),(532,865)]); label(369,787,'b/U D')
arrow([(615,890),(945,890)]); label(780,869,'U/U E')
arrow([(1028,867),(1352,663)]); label(1198,782,'b/U E')
arrow([(1390,685),(1390,1100),(80,1100),(80,650),(145,650)])
label(800,1100,'U/U D  •  volta ao primeiro símbolo restante')
arrow([(190,695),(190,875)]); label(190,790,'U/U D')
loop(570,340,'up',('a/a D','b/b D'))
loop(570,600,'up',('a/a D','b/b D'))
loop(570,890,'down',('a/a D','b/b D'))
loop(1390,640,'right',('a/a E','b/b E'))
for name,(x,y) in P.items():
    node(x,y,name,name=='qf')
text(190,983,'aceita',25,green,True)
line([(70,1160),(1630,1160)],'#d7e0eb',2)
text(70,1195,'Rótulo: lido/escrito movimento  |  U = branco  |  D = direita  |  E = esquerda',25,anchor='lm')
text(70,1236,'Cabeçote inicialmente no primeiro símbolo da entrada. qf é o único estado final.',25,anchor='lm')
text(70,1277,'Transição ausente: para e rejeita. Exemplos aceitos: ab, aaab, abbb, aabbab.',25,anchor='lm')
im.save(OUT/'diagrama.png')
c=canvas.Canvas(str(OUT/'diagrama.pdf'),pagesize=(1020,792))
c.setTitle('Máquina de Turing para aww^Rb')
c.drawImage(str(OUT/'diagrama.png'),0,0,width=1020,height=792)
c.showPage(); c.save()
(OUT/'transicoes.json').write_text(json.dumps([
    {'estado':q,'le':s,'proximo':r,'escreve':w,'move':m}
    for (q,s),(r,w,m) in transitions.items()],ensure_ascii=False,indent=2),encoding='utf-8')
