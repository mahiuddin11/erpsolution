SELECT t.product_id, p.name, t.qty, p.purchases_price, t.qty * COALESCE(p.purchases_price, 0) AS value FROM ( SELECT product_id, SUM(CASE WHEN status IN ('Opening','Purchase','Manual Purchase','Production','Transfer In','Return','Sale Return','Gain','Project to Branch') THEN quantity WHEN status IN ('Sale','Production Sale','Production Out','Damage','Lost','Transfer Out','Project Out','Project Use','Purchase Return','Branch to Project','Project To Project Out','Project Transfer Out') THEN -quantity ELSE 0 END) AS qty FROM stocks WHERE (project_id IS NULL OR project_id = 0) AND date <= '2024-12-31' GROUP BY product_id HAVING qty > 0 ) t JOIN products p ON p.id = t.product_id ORDER BY value DESC;
 Profiling [ Edit inline ] [ Edit ] [ Explain SQL ] [ Create PHP code ] [ Refresh ]

1
|			Number of rows: 
500
Filter rows: 
Search this table
product_id
name
qty
purchases_price
value Descending 1
2559
RO Membrane BW 30 PRO-400/34 Origin-USA
100
51245.37
5124537.00
2339
COD Test Tube Model : HI 839150
1
120000.00
120000.00
2698
0.2 Micron Cartridge Filter Size: 30"
40
2300.00
92000.00
1691
XSP 42-17/2.2I
2
28296.00
56592.00
2699
0.2 Micron PP Filter 20"
40
1400.00
56000.00
1591
4" S.S Flange  Grade: 304
21
2500.00
52500.00
1601
Bag Filter 30'' length 7'' Día
25
1000.00
25000.00
1689
2HP Motor With Gear
1
17800.00
17800.00
2701
Bag Filter Cartridge 10"
20
850.00
17000.00
1692
PP Filter Aqua 20"
100
80.00
8000.00
1693
Sterilizer set (China) Size : 55 Watt 1" Thread
1
7000.00
7000.00
1690
4"X5" SS Sheet ( 2mm)
1
6700.00
6700.00
2700
Staner Pipe 1.5"
4
1450.00
5800.00
2703
Gravel Size : 1/2"
4
500.00
2000.00
2704
Sand Coarac Silex 50kg/Bag Size : 1mm-2mm
5
400.00
2000.00
1225
RO Membrane, BW 30 PRO-400, Origin - USA
44
0.00
0.00
1235
RO Membrane, BW 30 PRO-4040, Origin-USA
180
0.00
0.00
1608
RO Membrane, SW30HRLE- 400 (Origin-USA)
36
NULL
0.00
1609
RO Membrane,  Fortilife™ - CR50,  Origin-USA
45
NULL
0.00
1611
Integra Tec Ultrafiltration XP 77 IG, Origin-China
10
NULL
0.00
1227
RO Membrane,  BW 30XHR RPO-400/34 Origin-USA
128
0.00
0.00
1233
RO Membrane, HSRO-4040-FF, Origin- USA
179
0.00
0.00
1613
Sodium Hypochlorite
10850
NULL
0.00
1539
Poly Aluminum Chloride (PAC)
66500
0.00
0.00
1656
Dosing Pump .45kw  6.3 Lt Per Hour at  3.5 Bar (Ma...
1
NULL
0.00
177
Centrifugal Pump .75kw /2900RPM
1
0.00
0.00
1646
Anion Resin
9025
NULL
0.00
1645
Anion Resin
2825
NULL
0.00
1694
4" Cup Brush
1
NULL
0.00
1695
3" Cup Brush
1
NULL
0.00
1696
4" Faf Disk
80
NULL
0.00
1697
4" Roller
2
NULL
0.00
1698
12 mm Drill Bit
2
NULL
0.00
1152
1
NULL
0.00
1223
RO Membrane,  BW 30 PRO-365, Origin-USA
18
0.00
0.00
1724
6" Gi Pipe ( Gold - 4 mm )
160
NULL
0.00
1650
4' X 8' SS Sheet ( 2 mm - 304 Grade )
1
NULL
0.00
1764
SS U Clamp par Pass making Cost
542
NULL
0.00
1703
2"  SS Pipe-3mm, Seamless
140
NULL
0.00
1705
2" SS Elbow- Welded
46
NULL
0.00
1736
2" SS Flange ( 304 - 10 k )
24
NULL
0.00
1721
2" SS Butterfly Valve ( Toyo )
4
NULL
0.00
1722
3" SS Flange ( 304 - 10 k )
32
NULL
0.00
1723
2" X 3" SS Reducer ( 304 )
4
NULL
0.00
1725
6" SS Ring Flange ( 304 - 10 K )
4
NULL
0.00
1730
6" Gi Elbow
2
NULL
0.00
1731
3" SS Pipe ( 304 - Seamless - 10 Sch )
280
NULL
0.00
1733
3" Ss Butterfly Valve ( Toyo )
4
NULL
0.00
1735
3 mm Rubber Gasket
1
NULL
0.00
1727
16 mm SS Nutbolt  5" long ( 201 )
170
NULL
0.00
1728
16 mm ss nutbolt 3" long ( 201 )
46
NULL
0.00
1729
12 mm ss nutbolt 4" long ( 201 )
24
NULL
0.00
1732
3" SS Elbow ( 304 - Welded )
35
NULL
0.00
964
2
NULL
0.00
1615
6" X 3" UPVC Reducer Socket
120
NULL
0.00
1654
18" Ms Gate Valve ( Ship )
1
NULL
0.00
1231
RO Membrane, HSRO-390-FF, Origin-USA
70
0.00
0.00
1792
Welding Machine
1
NULL
0.00
1793
Holder Cable
80
NULL
0.00
1624
Welding Rod 3.2
3
NULL
0.00
1854
3.2 ss welding rod ( 304 )
1
NULL
0.00
1853
Argon Gas (6.0)
3
NULL
0.00
1814
Red Oxide
2
NULL
0.00
1849
T - 6 Thinner
1
NULL
0.00
1850
4" Paint brush
2
NULL
0.00
1851
4" Roller
1
NULL
0.00
1852
4" Foam
2
NULL
0.00
1785
3" SS Thred Socket
16
NULL
0.00
1779
6" SS U Clam
2
NULL
0.00
1622
3" UPVC Valve Socket
16
NULL
0.00
967
6" Ms Elbow
6
0.00
0.00
1783
6" MS Elbow (45)
4
NULL
0.00
987
6" MS Ring Flange
4
0.00
0.00
1734
6" Ms Bon Flange ( 10 K )
4
NULL
0.00
783
3" MS Ring Flange
46
0.00
0.00
757
3" Ms Bon Flange
1
0.00
0.00
1856
1" SS Stainer ( Thread )
3
NULL
0.00
1857
6" SS butterfly valve ( Toyo )
1
NULL
0.00
1477
Anionic Polymer
400
0.00
0.00
1862
Clarifier Scrapper rail ( Ms Sheet - Thickness 8 m...
1370
NULL
0.00
1866
42 mm ss shaft ( 316 Grade )
9
NULL
0.00
1865
Making Cost
2
NULL
0.00
1864
24" X 30" SS Sheet ( 8 mm - 304 Grade )
30
NULL
0.00
1642
16 mm ss nutbolt 3" long
116
NULL
0.00
1874
10 mm ss nut bolt 1.5" long ( 304 )
280
NULL
0.00
1875
8 mm ss nut bolt 1.5" long ( 304 )
235
NULL
0.00
1867
10 " Wrench
1
NULL
0.00
1868
Welding hand Gloves
5
NULL
0.00
1869
12" Spirit Level
1
NULL
0.00
1870
12" Matam
1
NULL
0.00
128
50
NULL
0.00
1876
Welding Helmet
1
NULL
0.00
1878
Measurement Tape
1
NULL
0.00
1879
Marker pen
5
NULL
0.00
1880
Welding Machine
1
NULL
0.00
1907
SS304 perforated Sheet 2mm @ 3mm Hole 4'X8'
1
NULL
0.00
1908
1.5'' X 1.5'' SS304 box Channel
20
NULL
0.00
1840
1500 Liter PVC Tank White color
1
NULL
0.00
1839
10,000 Liter PVC Tank
2
NULL
0.00
1969
3" Butterfly Valve ( Kitz Copy )
8
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
1884
Hight-30 inch Width-24 inch Depth- 8 Inch  (18 Gra...
1
NULL
0.00
1281
40A TP MCB
1
0.00
0.00
1248
6
NULL
0.00
1267
2A MCB (SP)
1
0.00
0.00
1885
12 Amp  Magnetic Contactor
6
NULL
0.00
1886
4-6 Overload Really
5
NULL
0.00
1887
24 Hours Timer Reverse -Forward
1
NULL
0.00
1888
8 Pin  Relay With Base
6
NULL
0.00
1889
Big Size Auto Manual Selector  Switch
1
NULL
0.00
1890
25 mm  Auto Manual Selector  Switch
6
NULL
0.00
1891
indicator  Lamp (Red)
1
NULL
0.00
1892
indicator  Lamp (yellow)
7
NULL
0.00
1893
indicator  Lamp (Blue)
7
NULL
0.00
1894
2"X2" Upvc channel
7
NULL
0.00
1660
Aluminium Channel
5
NULL
0.00
1895
4 RM Foka Lux R.Y.B
48
NULL
0.00
1896
2.5 RM Foka Lux R.Y.B
48
NULL
0.00
1897
2.5 RM U Lux R.Y.B
48
NULL
0.00
1898
4 RM U Lux R.Y.B
48
NULL
0.00
1899
3X4 RM Cable
12
NULL
0.00
1900
3X2.5 RM Cable
21
NULL
0.00
1901
1X0.20 RM Cable  ( Blue)
320
NULL
0.00
1902
1X0.20 RM Cable  ( Black)
320
NULL
0.00
1904
2.5 RM Cable Lux U type ( Blue Color)
300
NULL
0.00
1662
Volt Meter
1
NULL
0.00
1905
6 RM Cable  Connector
36
NULL
0.00
1906
1.5 Suta 0.5 Inch Long Nut Bolt
24
NULL
0.00
1786
(2"x2") 3mm SS Angle
20
NULL
0.00
1633
thread Tap
153
NULL
0.00
1669
1" Upvc Valve Socket
30
NULL
0.00
1837
1" UPVC F Socket
28
NULL
0.00
743
3" Butterfly Valve
1
0.00
0.00
1637
Solution Gum
14
NULL
0.00
1917
1"X 1.5" R Scoket
8
NULL
0.00
1920
16mm Hammer Bit
1
NULL
0.00
1634
10 mm ss nut
70
NULL
0.00
1921
1" uPVC Join Socket
35
NULL
0.00
1737
6" Gi Pipe ( Diamond - 4. 85  mm )
100
NULL
0.00
2034
Safety Shoes
10
NULL
0.00
2038
Apron
20
NULL
0.00
1765
1" SS Thread Socket ( 304 )
100
NULL
0.00
969
6" Ms Flange
3
0.00
0.00
2012
8" MS Bon Cap
1
NULL
0.00
2013
10" MS Bone Cap
2
NULL
0.00
1045
8" MS Tee
1
0.00
0.00
2014
6" MS Valve
1
NULL
0.00
2015
(6" X 3") MS Reducer
1
NULL
0.00
2016
(8" X 6") MS Reducer
1
NULL
0.00
2018
(3"x1.5") MS C Channel
60
NULL
0.00
2019
1"  uPVC Elbow
30
NULL
0.00
2020
1"  uPVC Tee
24
NULL
0.00
2021
1"  uPVC Ball Valve
20
NULL
0.00
2022
1.5" uPVC Nipple
6
NULL
0.00
2023
(1"x1.5") uPVC Reducer
6
NULL
0.00
2024
1" uPVC NRV
3
NULL
0.00
1835
1" UPVC Union
50
NULL
0.00
2025
1.5" uPVC Pipe
110
NULL
0.00
2026
1" uPVC Pipe
380
NULL
0.00
2028
Chain Pully Block (1 Ton)
7
NULL
0.00
961
6" MS Bon Cap
1
0.00
0.00
2039
1.5" SS Y Strainer
3
NULL
0.00
2041
1" uPVC Ball Valve
3
NULL
0.00
2042
1" uPVC Tee
5
NULL
0.00
1666
1" UPVC Elbow
47
NULL
0.00
2043
1.5" uPVC NRV
3
NULL
0.00
2036
1.5" uPVc F Socket
6
NULL
0.00
2044
1.5" uPVC Valve Socket
6
NULL
0.00
2045
118 ml Solution Gum
1
NULL
0.00
2046
40 Hp Motor ( 1400 RPM - Brand - Fangda )
2
NULL
0.00
2078
800A MCCB
1
NULL
0.00
2079
50A MCCB
2
NULL
0.00
2081
80A MCCB
2
NULL
0.00
2082
100A MCCB
4
NULL
0.00
2083
MCB 6A (SP)
3
NULL
0.00
2084
MC 9A
16
NULL
0.00
2085
MC AX 12A
1
NULL
0.00
2086
MC AX 18A
5
NULL
0.00
2087
MC AX 25A
5
NULL
0.00
2088
MC AX 32A
6
NULL
0.00
2089
MC AX 40A
6
NULL
0.00
2090
MC AX 50A
4
NULL
0.00
2091
MC AX 65A
4
NULL
0.00
2092
MC AX 80A
10
NULL
0.00
1243
10-14 A Thermal Overload Realy
2
0.00
0.00
2093
(18-25)A Thermal Overload Relay
2
NULL
0.00
2094
(22-32)A Thermal Overload Relay
2
NULL
0.00
2095
(36-52)A Thermal Overload Relay
4
NULL
0.00
2096
MMS  0.65A
7
NULL
0.00
2097
MMS  (1-1.6)A
5
NULL
0.00
2098
MMS  (4-6.3)A
2
NULL
0.00
2099
MMS  (6.30-10)A
1
NULL
0.00
2100
MMS  (8-12)A
3
NULL
0.00
2101
MMS  (10-16)A
2
NULL
0.00
2102
MMS  (16-20)A
2
NULL
0.00
2103
MC (AUX NO Type)
16
NULL
0.00
2104
MC (AUX NC Type)
2
NULL
0.00
2105
MMS (AUX)
25
NULL
0.00
2106
180S Timer
14
NULL
0.00
2116
3/4" SS Pipe-(304-ERW)
460
NULL
0.00
2117
1" SS Pipe-(304-ERW)
220
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
2118
2" SS Pipe-(304-ERW)
360
NULL
0.00
2119
3" SS Pipe-(304-ERW)
20
NULL
0.00
2120
3/4" SS Pipe-(304-Decoration)
1900
NULL
0.00
2121
1.5" SS Pipe-(304-Decoration)
1200
NULL
0.00
2141
6mmX40mm SS Nut & Bolt
258
NULL
0.00
2142
20mmX50mm SS Nut & Bolt
37
NULL
0.00
2143
8mmX40mm SS Nut & Bolt
257
NULL
0.00
2144
14mmX100mm SS Nut & Bolt
193
NULL
0.00
2145
10mmX60mm SS Nut & Bolt
42
NULL
0.00
2146
10mmX40mm SS Nut & Bolt
58
NULL
0.00
2147
16mmX120mm SS Nut & Bolt
33
NULL
0.00
2148
14mmX75mm SS Nut & Bolt
71
NULL
0.00
2149
16mmX80mm SS Nut & Bolt
28
NULL
0.00
2150
12mmX60mm SS Nut & Bolt
14
NULL
0.00
2161
Capacitor 31.5 VF
15
NULL
0.00
1575
1.5" SS Pipe 2.77 MM , 10 Sch
360
NULL
0.00
1965
4" SS Pipe
161
NULL
0.00
2254
3000 mm ms vessel ( 12 mm sheet- length 2400 mm )
1
NULL
0.00
2255
3500 mm ms vessel ( 12 mm sheet- length 2400 mm )
1
NULL
0.00
2256
4' X 8' SS Perforated Sheet ( 304 )hole 8 mm
1
NULL
0.00
2257
4' X 8' SS Sheet ( 5 mm - 304 )
1
NULL
0.00
1805
2" uPVC F Socket
32
NULL
0.00
1834
2"X1" UPVC Reducer Socket
12
NULL
0.00
1617
2" UPVC Pipe Class-D
1
NULL
0.00
1836
1" upvc plain Socket
18
NULL
0.00
1618
1" UPVC Pipe Class-D
1
NULL
0.00
1802
2" uPVC Elbow
58
NULL
0.00
1619
Solution Gum
51
NULL
0.00
2273
5" GI Pipe ( Hatim - Special -6 mm )
160
NULL
0.00
2274
4" X 5" Ms R Socket
2
NULL
0.00
2275
5" Ms Elbow
10
NULL
0.00
2276
5" Ms Tee
2
NULL
0.00
935
5" Ms Flange
26
0.00
0.00
2261
5" SS Tee(SCH-304)
2
NULL
0.00
2262
4" SS Flange(SCH-304)
1
NULL
0.00
2263
5" SS Flange(SCH-304)
26
NULL
0.00
2264
6" SS Flange (SCH-304)
1
NULL
0.00
2260
5"SS Elbow Welded Type (SCH-304)
9
NULL
0.00
2259
4"X5" SS Reducer (SCH-304)
2
NULL
0.00
2267
5" SS Pipe (Seamless-SCH-304)
160
NULL
0.00
2266
5" SS Flexible joint (Flange Type-SCH-304)
4
NULL
0.00
2268
5" SS NRV (Disk Type-ANIX Original)
2
NULL
0.00
1820
1" uPVC Ball Valve
10
NULL
0.00
2067
1" uPVC Nipple
6
NULL
0.00
2269
14mm MS Nut Bolt 8" Long
48
NULL
0.00
2270
14mm MS Nut Bolt 6" Long
180
NULL
0.00
2271
14mm SS Nut Bolt 3" Long
120
NULL
0.00
2272
Solution Gum
3
NULL
0.00
2209
2 Hp Gear Motor
5
NULL
0.00
2210
30 mm ss shaft ( 304 )Ship
114
NULL
0.00
2211
2" SS fatbar ( 5 mm - 304 )Ship
32
NULL
0.00
2212
45 mm ss bush ( 304 )
5
NULL
0.00
2337
COD Reagent Kit-Model HI93754B-25
1
NULL
0.00
2393
3" x 1" uPVC Sadel Clamp
50
NULL
0.00
2278
0.65 RM Blue  Cable
2296
NULL
0.00
2279
0.65 RM Black  Cable
656
NULL
0.00
2280
0.65 RM Red  Cable
328
NULL
0.00
2285
1X2.5 RM Red Cable
328
NULL
0.00
2286
1X2.5 RM Yellow Cable
328
NULL
0.00
2287
1X2.5 RM Blue Cable
328
NULL
0.00
2289
1X4 RM Cable (R-Y-B)
60
NULL
0.00
2291
1X6 RM Cable (R-BLA)
60
NULL
0.00
2292
1X6 RM Cable (R-Y-B)
90
NULL
0.00
2294
1X10 RM Cable (R-Y-B)
90
NULL
0.00
2295
1X6 RM NYY Cable (Earthing)
9
NULL
0.00
2296
1X16 RM BYA Cable (R-Y-B)
90
NULL
0.00
2297
1X25 RM NYY Cable (R-Y-B)
150
NULL
0.00
2298
4X25 RM NYY Cable
21
NULL
0.00
2299
25 RM Cable Lugs(R-Y-B)
156
NULL
0.00
2300
25 RM Cable Shoe(R-Y-B)
156
NULL
0.00
2301
16 RM Cable Shoe(R-Y-B)
50
NULL
0.00
2302
16 RM Cable Lugs(R-Y-B)
50
NULL
0.00
2303
10 RM Cable Lugs(R-Y-B)
50
NULL
0.00
2304
10 RM Cable Shoe(R-Y-B)
50
NULL
0.00
2305
6 RM Cable Lugs(R-Y-B-U Type)
80
NULL
0.00
2306
6 RM Cable Lugs(R-Y-B O Type)
24
NULL
0.00
2307
4 RM Cable Lugs(R-Y-B U Type)
50
NULL
0.00
2308
4 RM Cable Lugs(R-Y-B O Type)
70
NULL
0.00
2309
2.5 RM Cable Lugs(R-Y-B)
1200
NULL
0.00
2310
DC Power Supply(24 V)
1
NULL
0.00
1763
MCB (16 A-DP)
1
NULL
0.00
2311
Selector Switch (on-off-on-22mm)
40
NULL
0.00
2312
MCB 2A SP
6
NULL
0.00
2313
Indicator Lamp (R-Y-B)
21
NULL
0.00
2314
Emergency Switch (22mm)
1
NULL
0.00
2315
Push Switch Red
1
NULL
0.00
2316
Buzzer(D-22mm)
1
NULL
0.00
2317
Glass Fuse(6A)
3
NULL
0.00
2318
C-T  350/5 A
3
NULL
0.00
2319
C-T  Meter ( Analog)
6
NULL
0.00
2320
4" Fan
4
NULL
0.00
2321
Cable Connector 6A
100
NULL
0.00
2322
Cable Connector 10A
8
NULL
0.00
2323
Panel Light
5
NULL
0.00
2324
Door Limit Switch
5
NULL
0.00
2325
DC Relay With Base
36
NULL
0.00
2326
Spiral 1"
2
NULL
0.00
2327
Spiral 1/2"
3
NULL
0.00
2328
25 RM Cable Gland
15
NULL
0.00
2329
16 RM Cable Gland
15
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
2330
10 RM Cable Gland
15
NULL
0.00
2331
6 RM Cable Gland
15
NULL
0.00
2332
4 RM Cable Gland
15
NULL
0.00
2333
2.5 RM Cable Gland
40
NULL
0.00
2335
Cable Tie (100mm)
5
NULL
0.00
2336
Digital Ampere Meter
1
NULL
0.00
2338
2" uPVC Channel
20
NULL
0.00
1755
Aluminium channel
18
NULL
0.00
2340
6mm SS Nut Bolt 1.5" Long (non grade)
100
NULL
0.00
2341
8mm SS Nut Bolt 1.5" Long (non grade)
40
NULL
0.00
2342
10mm SS Nut Bolt 1.5" Long (non grade)
40
NULL
0.00
2343
5mm SS Nut Bolt 1.5" Long (non grade)
60
NULL
0.00
2344
Star Screw Driver
2
NULL
0.00
2345
Cutting Plus
1
NULL
0.00
2346
Star Screw Driver 8"
1
NULL
0.00
2347
White Tap
2
NULL
0.00
2349
Cable  Capper
1
NULL
0.00
2350
LNK Set
1
NULL
0.00
2351
Hydraulic Lux Punch
1
NULL
0.00
2352
Wire Striper
2
NULL
0.00
1631
Proximity Sensor
8
NULL
0.00
799
3" Upvc Elbow
68
0.00
0.00
1614
3" UPVC Flange  (GREY) Fixt
50
NULL
0.00
1616
3" UPVC Pipe Class-D (SPL)
220
NULL
0.00
1620
6" SS Elbow 304
8
NULL
0.00
2394
Digital Clamp Meter (Hioki 3280-10F-Made in Japan)
1
NULL
0.00
1936
3/4" SS Union
32
NULL
0.00
1951
1" SS Union
6
NULL
0.00
1944
1.5" SS Union
12
NULL
0.00
2122
0.5" SS Ball valve
3
NULL
0.00
2123
3/4" SS Ball valve
5
NULL
0.00
1947
1.5" SS Ball Valve
12
NULL
0.00
2124
2" SS Ball valve
12
NULL
0.00
847
4" Ms Butterfly Valve
8
0.00
0.00
2125
2.5" SS Non Return Valve
10
NULL
0.00
1973
1.5" SS ring Flange
21
NULL
0.00
2126
3/4" SS Elbow
20
NULL
0.00
2127
1" SS Elbow
2
NULL
0.00
1949
1.5" SS Elbow(90°)
18
NULL
0.00
2353
4" SS Flange(SCH-304- Welded Type)
8
NULL
0.00
2354
6" SS Flange(SCH-304- Welded Type)
1
NULL
0.00
2356
19mm SS Bend(F.G- Decoration- SCH -304)
73
NULL
0.00
2357
38mm SS Bend(F.G- Decoration- SCH -304)
73
NULL
0.00
2358
2"X1.5" SS Reducer Socket
30
NULL
0.00
1726
6" SS Bon Flange ( 304 - 10 K )
2
NULL
0.00
2360
1.5" SS Bon Cap (Welded Type-SCH-304)
24
NULL
0.00
2359
4" SS Bon Flange
2
NULL
0.00
2362
6" SS Bon Cap (SCH-304-Welded Type)
10
NULL
0.00
2363
4" SS Bon Cap (SCH-304-Welded Type)
10
NULL
0.00
2364
8" SS Bon Cap (SCH-304-Welded Type)
2
NULL
0.00
2365
3/4" X 8" SS Short Pipe Nipple (SCH-304)
75
NULL
0.00
2366
1.5" X 6" SS Short Pipe Nipple (SCH-304)
35
NULL
0.00
2367
2" SS  Nipple(SCH-304)
10
NULL
0.00
2370
4"X10Kg  Pressure Gauge(SCH-304-Oil Type)
2
NULL
0.00
2371
4" SS Rubber Joint (White Flange)
3
NULL
0.00
2372
2" SS Rubber Joint (TT)
10
NULL
0.00
2373
1.5" SS Nipple(SCH-304)
7
NULL
0.00
2374
1"X6" SS Short Pipe Nipple
14
NULL
0.00
1982
8" SS Pipe
20
NULL
0.00
1863
2" X 1.5" Ms Suja tala ( 5 mm )
20
NULL
0.00
1627
Cotton hand gloves
2
NULL
0.00
1628
hemer drill bit
10
NULL
0.00
1625
4" Cutting Disk
501
NULL
0.00
1629
Granding Disk 4"
30
NULL
0.00
1636
Ring Daly Set
1
NULL
0.00
2401
8mm MS Nut Bolt 1" Long
60
NULL
0.00
2403
6mm MS Nut Bolt 1" Long
80
NULL
0.00
2404
1" MS Reupping Screw
200
NULL
0.00
2405
8mm Iron Drill Bit
1
NULL
0.00
2406
4"X2" MS C Channel
120
NULL
0.00
2407
5" UPVC Pipe Class-C
200
NULL
0.00
2408
1" uPVC Tank Fittings
4
NULL
0.00
2409
2.5" uPVC Valve Socket
2
NULL
0.00
2410
2.5"X3" uPVC R Socket
2
NULL
0.00
2411
4"X3" uPVC R Socket
2
NULL
0.00
2412
3" uPVC Union
6
NULL
0.00
2413
5" uPVC Elbow
7
NULL
0.00
2414
5" uPVC Tee
3
NULL
0.00
2415
5" uPVC Fixed Flange
2
NULL
0.00
2416
8" uPVC Elbow
4
NULL
0.00
2417
8" uPVC Tee
3
NULL
0.00
2418
8"X6" uPVC R Socket
2
NULL
0.00
2419
6" uPVC  Elbow
3
NULL
0.00
2420
12"X6" uPVC R Socket
2
NULL
0.00
2423
4"X2" uPVC Sanitary Reducer
2
NULL
0.00
2424
4"X2" uPVC Sanitary Tee
5
NULL
0.00
2425
2" uPVC Sanitary Long Bend
6
NULL
0.00
2426
4" uPVC Sanitary Long Bend
10
NULL
0.00
2427
2" uPVC Sanitary Pipe(2.4mm)
80
NULL
0.00
2428
4" uPVC Sanitary Pipe(2.4mm)
220
NULL
0.00
2429
4"X3" Cable Tray(20 Gauge)
64
NULL
0.00
2430
8"X4" Cable Tray(20 Gauge)
112
NULL
0.00
2431
1" SS Full Dia U Clump
50
NULL
0.00
2432
2" SS Full Dia U Clump
15
NULL
0.00
2433
4" SS Full Dia U Clump
50
NULL
0.00
2443
VFD 30 KW/ 40 HP
1
NULL
0.00
2444
Panel Size: (HxLxD) 1800x4000x700mm) with all 7035...
1
NULL
0.00
2445
Mine & Connecting Copper
1
NULL
0.00
2446
2" SS Elbow (Welded Type)
12
NULL
0.00
2447
2" SS Tee (SCH)
1
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
2449
2" SS Non Return Valve(Flange Type)
2
NULL
0.00
2450
3" SS Tee (Welded Type-304)
2
NULL
0.00
2451
3"X2.5" SS Reducer Socket(SCH)
2
NULL
0.00
2452
2" SS NRV (Disk Type)
2
NULL
0.00
2453
16mmX80mm SS Nut & Bolt With Washer (304)
110
NULL
0.00
2454
16mmX120mm SS Nut & Bolt With Washer (304)
70
NULL
0.00
2455
2"X2" 4mm MS Angle
40
NULL
0.00
2456
2" MS Flange 10K
22
NULL
0.00
2457
2.5" MS Flange (Hole to Hole 130mm)
2
NULL
0.00
2458
3" MS Flange(10K)
16
NULL
0.00
2462
3 mm ss sheet ( 304 Grade )
55
NULL
0.00
2463
Laser Cutting
901
NULL
0.00
2464
FM - 38 ( V- Belt )
2
NULL
0.00
2465
50 mm ss shaft ( 304 )
4
NULL
0.00
2466
1 Pcs SS Shaft , 2 pcs Fan & 30 mm ss Shaft Cuttin...
5
NULL
0.00
2467
MCCB T.P 100 Amp
1
NULL
0.00
2468
MCCB T.P 80 Amp
2
NULL
0.00
2469
8.5"X4.5" Cable Tray Elbow
1
NULL
0.00
2470
Lamp with Push Switch
1
NULL
0.00
855
4" MS Flange (10k)
1
0.00
0.00
2472
6"X5" MS Reducer
1
NULL
0.00
2491
Hot Dip Galvanizing
1
NULL
0.00
2492
Hypo Chemical Jar 30 Ltr.
150
NULL
0.00
2493
PP Filter 40 Inch 480 gm (Logic)
240
NULL
0.00
2494
4' X 8' SS Sheet ( 304 - 1.2 mm )
8
NULL
0.00
1716
2X2.5 RM Cable
328
NULL
0.00
2499
4' X 8' SS Perforated Sheet ( 304 )hole 2.5 mm -Th...
2
NULL
0.00
1651
4' X 8' SS Sheet ( 3 mm - 304 Grade )
1
NULL
0.00
1649
4' X 8' SS Sheet ( 4 mm - 304 Grade )
7
NULL
0.00
2502
Solution Gum ( ERA )
2
NULL
0.00
2504
1"  Brass Ball Cock
1
NULL
0.00
2505
2" uPVC Socket
5
NULL
0.00
2503
2" X 1" uPVC Thread Tee
1
NULL
0.00
2513
3Phase male-female plug socket 32A
18
NULL
0.00
2514
4Phase male-female plug socket 32A
18
NULL
0.00
2515
Auto Circuit Breaker MCB DP 32A
14
NULL
0.00
2516
Auto Circuit Breaker MCB DP 63A
14
NULL
0.00
2517
(24inchX32inchX9inch) D-B Board Havy
2
NULL
0.00
2518
6 Pin with Combine Multi Socket (Havy)
12
NULL
0.00
2521
2 Gang Switch Combine Socket
2
NULL
0.00
2520
PVC Tape
3
NULL
0.00
2522
LED Flash Light 200 Watt (Osaka)
2
NULL
0.00
2523
20mmX5mm Copper Busbar
12
NULL
0.00
2525
20mm Heat Shrink Tube (R-Y-B)
15
NULL
0.00
2524
Busbar Insulator Havy
16
NULL
0.00
2547
1.5"X5mm SS Flate bar (304)
24
NULL
0.00
2548
(1.5"X1.5")5mm SS Angle(304)
80
NULL
0.00
2549
(1"X1")5mm SS Angle(304)
40
NULL
0.00
2550
3" uPVC Pipe (Class -D) Lira
640
NULL
0.00
2551
6" uPVC Pipe (Class -D) Lira
20
NULL
0.00
2552
1.5" uPVC Pipe (Class -D) Lira
30
NULL
0.00
2553
1/2" uPVC Pipe (Class -D) Lira
160
NULL
0.00
2069
3" uPVC Moving Flange
29
NULL
0.00
2554
1/2" SS U Clamp
24
NULL
0.00
1700
2" SS U Clamp
90
NULL
0.00
1962
6" SS U Clamp
48
NULL
0.00
2556
8" SS U Clamp
8
NULL
0.00
2557
16mm SS Nut Bolt 2" Long(304)
30
NULL
0.00
2558
20mm SS Nut Bolt 2" Long(304)
10
NULL
0.00
2560
1" SS Pipe(SCH10- 304)
240
NULL
0.00
2562
8mm MS Plate
1
NULL
0.00
2563
(4ftX8ft)5mm SS Sheet
1
NULL
0.00
2564
4 mm Rubber Gasket
100
NULL
0.00
2567
1.5'' SS Pipe 6mm
120
NULL
0.00
2596
Ball Bearing 6309Z
4
NULL
0.00
2597
Ball Bearing 6305Z
2
NULL
0.00
2598
Oil Seal (62X25X8)
2
NULL
0.00
2599
Oil Seal (78X55X12)
4
NULL
0.00
2600
Mechanical Seal
2
NULL
0.00
2495
3/4" X 3/4" SS Box ( 304 - 1 mm )
240
NULL
0.00
2496
1" X 1" SS Box ( 304 - 1.5 mm )
200
NULL
0.00
2544
1.5"X1.5" 3mm SS Angle(304)
260
NULL
0.00
2381
2.5" SS Flange( Hole Center to Center 125mm)
2
NULL
0.00
2490
4'' SS Elboe
36
NULL
0.00
2162
4'' SS Flange
70
NULL
0.00
2075
NRV 4"
5
NULL
0.00
2565
5'' Butterfly Valve (TOYO)
4
NULL
0.00
135
Gear Motor 4 Hp
1
0.00
0.00
2613
36 mm ss shaft ( 304 Grade )
55
NULL
0.00
2616
1.5" Dia 8" Long SS Shaft ( 304 grade )
3
NULL
0.00
2500
MIG Welding Wire (Size-1.2)
1
NULL
0.00
2501
TCT Hole Saw (16mm)
2
NULL
0.00
2612
Clarifier Scrapper rail ( Ms Sheet - Thickness 8 m...
284
NULL
0.00
2530
12mm SS Nut Bolt 3" Long with Washer (304)
20
NULL
0.00
2531
16mm SS Nut Bolt 3" Long(304)
100
NULL
0.00
2534
16mm Washer (304)
250
NULL
0.00
2535
16mm SS nut Bolt 5" Long with Washer (304)
100
NULL
0.00
2536
2.4mm SS welding Rod
1
NULL
0.00
2537
4" 6mm Grinding Disk
2
NULL
0.00
2482
14mm Hammer Bit 6" Long
2
NULL
0.00
2481
12mm Hammer Bit 6" Long
1
NULL
0.00
2539
3" SS Elbow(304)
1
NULL
0.00
2540
3" SS Ring Flange(304)
1
NULL
0.00
2542
6" MS Ring Flange(304)
1
NULL
0.00
2543
6" MS Elbow (304)
1
NULL
0.00
2545
uPVC Gum(ERA)
5
NULL
0.00
1838
Blower Belt-B66
6
NULL
0.00
2488
Blower TH-150
1
NULL
0.00
2489
50 HP Motor  RPM-1450
1
NULL
0.00
2670
2.5" Hose Pipe
250
NULL
0.00

product_id
name
qty
purchases_price
value Descending 1
2671
Rubber Hand Gloves
4
NULL
0.00
2672
Hacks Blade
1
NULL
0.00
2673
Tester
1
NULL
0.00
2674
2.5" Clam
10
NULL
0.00
1647
Cation Resin
9775
NULL
0.00
1771
16" Butterfly Valve
2
NULL
0.00
2506
14" Butterfly Valve
3
NULL
0.00
1770
10" Butterfly Valve
7
NULL
0.00
2507
14" Flexible Joint
3
NULL
0.00
2508
10" Flexible Joint
3
NULL
0.00
2509
10" SS NRV
3
NULL
0.00
2510
4" SS NRV
2
NULL
0.00
2511
6" Flexible Joint
2
NULL
0.00
2512
4" Flexible Joint
2
NULL
0.00
2240
4" Pressure Meter(10Kg)
6
NULL
0.00
2526
12 x 50 mm SS Nut Bolt with Double Washer
100
NULL
0.00
2527
10 x 50 mm Nut Bolt with Double Washer
100
NULL
0.00
2528
8 x 50 mm Nut Bolt with Double Washer
100
NULL
0.00
2624
Gear Oil 150 Grade
100
NULL
0.00
1922
Tank 500L
9
NULL
0.00
2605
1000L Tank
4
NULL
0.00
2606
2000L Tank
2
NULL
0.00
2675
12" Dia SS Chain Pinion & 40" SS Ring Making Purpo...
1
NULL
0.00
2676
1 Set Conveyor Screw making Purpose
1
NULL
0.00
2677
1/2" Nipple With Bush
12
NULL
0.00
2678
1" Nipple
3
NULL
0.00
2679
1.5" SS Hose Clamp
4
NULL
0.00
2680
1" SS Hose Clamp
4
NULL
0.00
2681
SS Ring Hose Pipe
7
NULL
0.00
2682
12" SS Flange 16mm Thick-304
4
NULL
0.00
2684
14ft 50mm SS Shaft-304
72
NULL
0.00
2686
(2" X14ft) 6mm SS Flat bar -304
10
NULL
0.00
2687
75mm SS Bosh
8
NULL
0.00
2688
75mm SS Bosh-304
1
NULL
0.00
2689
(4"X 1") 3mm SS Chain-304
60
NULL
0.00
2690
(40mm X20mm X2") Teflon Brush
1
NULL
0.00
2691
1/2" SS Socket
12
NULL
0.00
2692
1" SS Ball Valve (Thread Type) Hico
2
NULL
0.00
2693
1" SS Nipple-304
32
NULL
0.00
2694
1" SS Tee (T.T)
1
NULL
0.00
2695
(11/2" X 11/2" X 3mm) SS Angle -304
20
NULL
0.00
2696
3mm Rubber Gasket
120
NULL
0.00
2568
(4ftX2ft) 3mm SS Sheet
1
NULL
0.00
2569
5" MS NRV Disc Type
4
NULL
0.00
2008
1.5" Upvc Union
8
NULL
0.00
2010
1.5" Upvc Elbow
12
NULL
0.00
2032
1.5" uPVC Ball Valve
4
NULL
0.00
2571
1.5" uPVC Join Socket
8
NULL
0.00
2570
1.5" uPVC Tee
3
NULL
0.00
2573
3" uPVC NRV
2
NULL
0.00
2574
5" uPVC Flange
8
NULL
0.00
2575
5" uPVC Elbow
3
NULL
0.00
2572
1.5" uPVC Tank Fittings
1
NULL
0.00
2576
5" uPVC Butterfly Valve
4
NULL
0.00
2579
2.5" uPVC Pipe
20
NULL
0.00
2580
3mm Rubber Gasket
17
NULL
0.00
2581
2.5 RM Copper Cable Lugs O Type
50
NULL
0.00
2582
2.5 RM Copper Cable Lugs Pin Type
50
NULL
0.00
2583
10 RM Copper Cable Lugs O Type
30
NULL
0.00
2584
10 RM Copper Cable Lugs Pin Type
30
NULL
0.00
2585
25 RM Copper Cable Lugs O Type
50
NULL
0.00
2587
25 RM Copper Cable Lugs Pin Type
50
NULL
0.00
2588
35 RM Copper Cable Lugs O Type
12
NULL
0.00
2589
35 RM Copper Cable Lugs Pin Type
12
NULL
0.00
2590
Plastic Cable Gland (PG-65)
14
NULL
0.00
2591
PIB Tape
2
NULL
0.00
2593
PVC Tape (R-Y-B)
25
NULL
0.00
2592
65mm Metal Hole Saw
1
NULL
0.00
2702
Gravel Size : 1/4"
8
0.00
0.00
2705
50 Ltr Plastic Gallon
2
NULL
0.00
1772
Anti-foam
75
NULL
0.00
1483
Anticaking Agent ( Sodium Ferrocyanide )
50
0.00
0.00
2714
SS Welding Rod
59
NULL
0.00
2715
Tine-Steel
5
NULL
0.00
2642
1.5 Kw Motor
1
NULL
0.00
2643
0.75 Kw Motor (1450RPM)
1
NULL
0.00
2645
1.5 Kw Gear (1:40)
1
NULL
0.00
2610
1.5 Kw Gear (1:20)
1
NULL
0.00
2611
0.75 Kw Gear (1:10)
2
NULL
0.00
2620
2'' ss flat Bar
421
NULL
0.00
2621
16 X 80 SS nut Bolt
280
NULL
0.00
2623
50 X 50 Square Washer 4mm H-14mm
220
NULL
0.00
2622
4'' SS U Clamp H-14mm (Full Dia)
100
NULL
0.00
2391
12mmX 100mm SS Royal Bolt
250
NULL
0.00
617
2" Gi Bon Cap
5
0.00
0.00
1803
2" uPVC Union
28
NULL
0.00
1806
2" uPVC Ball Valve
16
NULL
0.00
2723
6"X5" uPVC Bush
4
NULL
0.00
2578
6" uPVC Flange
4
NULL
0.00
2724
5"X3" uPVC Reducer
1
NULL
0.00
2725
5"X2" uPVC Reducer
2
NULL
0.00
2726
3" uPVC Ball Valve
3
NULL
0.00
2727
500 ml Solution Gum
5
NULL
0.00
2728
2" uPVC Pipe
360
NULL
0.00
2729
3/4" uPVC Union
4
NULL
0.00
2730
3/4" uPVC Ball Valve
4
NULL
0.00
2731
3/4" uPVC Valve Socket
12
NULL
0.00
1621
3" UPVC Tee
4
NULL
0.00
2732
3/4" GI Socket
4
NULL
0.00
1685
3/4" Hose Pipe
15
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
2073
3" uPVC Pipe
60
NULL
0.00
2733
Thread Tap
24
NULL
0.00
2734
3mm SS Sheet Cutting Purpose
290
NULL
0.00
2735
2"X2" SS Flat bar 14mm Hole Purpose
220
NULL
0.00
2756
( 5ft X 10ft )3mm SS Sheet-304
2
NULL
0.00
2757
( 4ft X 8ft ) 3mm SS Sheet-304
1
NULL
0.00
2758
(2"X2") 4mm SS Angle -304
220
NULL
0.00
2760
(1" X 1" ) 3mm SS Angle -304
40
NULL
0.00
2761
(1.5" X 1.5" ) 3mm SS Angle-304
60
NULL
0.00
2762
1" Dia  SS Welded Type Elbow
8
NULL
0.00
2763
2" SS Welded Type Elbow(3mm)-304
3
NULL
0.00
2764
1.5" SS Welded Type Elbow (3mm) -304
3
NULL
0.00
2765
1.5" SS Flange (10k-304)
2
NULL
0.00
2766
3/4" SS Union -(SCH-304)
5
NULL
0.00
2767
1" SS Union-(SCH-304)
14
NULL
0.00
2768
1" SS Ball Valve (Flow Touch )Thread Type
2
NULL
0.00
2754
1.5" SS Nipple
6
NULL
0.00
2770
2" MS Butterfly Valve (Toyo)
2
NULL
0.00
519
1.5" Ms Butterfuly Valve
1
0.00
0.00
2771
1" SS U Clamp (Full Dia)
100
NULL
0.00
2772
1.5" SS U Clamp (Full Dia)
5
NULL
0.00
2773
2" SS U Clamp (Full Dia )
15
NULL
0.00
2774
Head screen
1
NULL
0.00
2775
4" 3mm Cutting Disk
25
NULL
0.00
2777
4" 3mm Series Disc
30
NULL
0.00
2778
5m Measuring Tape
2
NULL
0.00
2779
2.4mm filler rod-304
5
NULL
0.00
2780
2.4mm Tungsten Rod
10
NULL
0.00
2659
Argon Hand Gloves
1
NULL
0.00
1635
Cotton hand gloves
12
NULL
0.00
2782
2.4mm Nozzle Body
5
NULL
0.00
2783
2.4mm Nozzle
10
NULL
0.00
2784
Ceramic Cup (No. 7)
4
NULL
0.00
2785
Ceramic Cup (No. 4,5,6)
15
NULL
0.00
2786
Black glass
5
NULL
0.00
2787
Welding & Bending Work Purpose
1
NULL
0.00
2789
30 kg Empty Jar
200
0.00
0.00
2791
Enamel Silver Paint
1
NULL
0.00
2792
Enamel Ash Grey paint
1
NULL
0.00
2776
4" 3mm Series Disk
12
NULL
0.00
2793
Hand Gloves
2
NULL
0.00
2794
6 Pin Socket with Support
6
NULL
0.00
2801
2" GI Socket
1
NULL
0.00
623
2" GI Nipple
1
0.00
0.00
2802
2"X 1/2 GI Reducer
1
NULL
0.00
2804
2" Brass Ball cock
1
NULL
0.00
2817
Oil Seal (130X85X12)
2
NULL
0.00
2818
SS Wheel
4
NULL
0.00
2819
1" SS Pipe Clamp
2
NULL
0.00
2806
1" Nipple 6" Long (1 Side thread)
24
NULL
0.00
2807
3/4" Nipple 6" long (1 side Thread)
10
NULL
0.00
2808
(8mm X 75mm) SS Nut Bolt
20
NULL
0.00
2809
Argon Gas (10.0)
1
NULL
0.00
2233
4'X8' SS Perfored Sheet 4mm Hole
1
NULL
0.00
2845
4' X 8' X 2 mm X 5 mm Hole  Perforated Sheet ( 304...
3
NULL
0.00
2060
5" SS Pipe
40
NULL
0.00
2052
5" SS Elbow
6
NULL
0.00
865
4" Ms NRV Disk Type
1
0.00
0.00
2814
SS Hole Saw (30 mm)
6
NULL
0.00
2816
6mm Drill Bit
10
NULL
0.00
2712
TDS Meter (Benchtop Type-Range-(50000ppm-80000ppm)
1
NULL
0.00
2881
K2 SS Jel
1
NULL
0.00
2883
12mm SS Nut bolt with Washer
210
NULL
0.00
2882
1"x6"x6" Rubber Sheet
1
NULL
0.00
2840
2" SS Angle 4mm
80
NULL
0.00
2842
2" X2" SS Decoration Box 1.5mm-304
1
NULL
0.00
2843
1.5" X1.5" SS Decoration Box 1.5mm-304
120
NULL
0.00
2821
(25mm X 3mm ) SS Flat Bar
1
NULL
0.00
2822
(4ft X 8ft ) SS Net Sheet
1
NULL
0.00
2823
(25mm X 4ft 4inch) SS Shaft with 2 Fan (1ft X 6mm)
1
NULL
0.00
2824
(25mm X 5ft) SS Shaft with 2 Fan (1ft X 6mm)
1
NULL
0.00
2825
6"X4" SS Reducer
1
NULL
0.00
2826
6" SS Flange
1
NULL
0.00
2055
4" SS Flange
1
NULL
0.00
2128
4" SS Elbow
1
NULL
0.00
2827
4" SS F Socket (Inside Thread )
1
NULL
0.00
2829
4" uPVC Valve Socket
2
NULL
0.00
2830
4" uPVC Tank Fitting
1
NULL
0.00
2113
4" uPVC Elbow
3
NULL
0.00
2831
4" uPVC Flange
2
NULL
0.00
2832
4" uPVC Ball Valve
1
NULL
0.00
2074
4" uPVC Pipe
20
NULL
0.00
2833
2" X 1.5" uPVC R Socket
2
NULL
0.00
1801
2" uPVC Valve Socket
6
NULL
0.00
2834
2" uPVC Tee
19
NULL
0.00
2812
2" uPVC Join Socket
20
NULL
0.00
2835
2" X 3/4" uPVC R Socket
4
NULL
0.00
2111
8mm Pneumatic Pipe
40
NULL
0.00
2836
10mm Pneumatic Pipe
40
NULL
0.00
2837
4" metal Cutting Disk
3
NULL
0.00
2838
4"X3mm Grinding Disc
11
NULL
0.00
2839
3.2mm Welding Rod
2
NULL
0.00
2861
(1.5"X1.5") 1.5mm SS Decoration Box
100
NULL
0.00
2862
2 mm (1"X1")  SS Angle
40
NULL
0.00
2864
25mm SS Shaft (5' Long)
10
NULL
0.00
2851
12mm SS Nut Bolt 1.5" Long
30
NULL
0.00
2868
12mm X 5" SS Nut Bolt with Double Washer
30
NULL
0.00
2869
6" SS Spring
2
NULL
0.00
2870
2"X2" SS Angle 2mm
20
NULL
0.00
2871
(4ftX8ft) 2mm Net Sheet(2.5mm hole)
2
NULL
0.00
product_id
name
qty
purchases_price
value Descending 1
 
2251
4ft X 8ft SS 3mm Sheet
2
NULL
0.00
2872
1" SS Cup Bearing
4
NULL
0.00
2873
(40mmX5") Teflon Brush
4
NULL
0.00
2841
1.5" X1.5" SS Decoration Box 1.5mm
80
NULL
0.00
2874
24mm X 5" Teflon Brush
4
NULL
0.00
2854
12mm SS Nut Bolt 1.5" Long with Double Washer
30
NULL
0.00
2856
12mm SS Nut Bolt 5" Long with Double Washer
30
NULL
0.00
2857
6" SS Spring
2
NULL
0.00
1914
2 mm (2"X2")  SS Angle
20
NULL
0.00
2875
SS Hole Saw (25 mm)
3
NULL
0.00
2876
12 mm SS Bit
4
NULL
0.00
2877
(N/A) 14 mm SS Bit
4
NULL
0.00
2878
SS Chemical
1
NULL
0.00
2886
6mm Rubber Gasket
56
NULL
0.00
2885
2mm Rubber Gasket
11
NULL
0.00
2887
10mm SS Sheet
28
NULL
0.00
2888
Bearing (uef-210)
2
NULL
0.00
2889
Bearing (uct-210)
2
NULL
0.00
2895
(16x50)mm Nut Bolt with Double Washer
36
NULL
0.00
2896
(10x25)mm SS Nut Bolt with Double Washer
60
NULL
0.00
2897
(8x40)mm SS Nut Bolt with Double Washer
200
NULL
0.00
2898
24mm SS Rod
2
NULL
0.00
75
Motor with Gear Box 2.2kw
1
0.00
0.00
2901
6ft Teflon brush
9
NULL
0.00
2902
6ft Teflon & Lealon Bursh
1
NULL
0.00
2892
(4x8) 2mm SS Sheet
7
NULL
0.00
2904
SS Sheet Cutting & folding
1
NULL
0.00
2880
10" Cable Tie (Black Color)
10
NULL
0.00
2927
1.25" Hose Pipe
12
NULL
0.00
2928
2" SS Hose Clamp
2
NULL
0.00
2930
1.5" SS Pipe Clamp (304)
2
NULL
0.00
2931
16mm SS Square Bar-304
4
NULL
0.00
2932
4' X 8' SS Sheet ( 4mm -304 Grade )
100
NULL
0.00
2933
24mm SS Nut-201
8
NULL
0.00
2934
SS Nut bolt and Flat Washer-(304)
48
NULL
0.00
2935
50mm X 25mm X 3" X 56" Long Teflon Brash
8
NULL
0.00
2937
( 1.5"X1.5" ) 3mm SS Angle
60
NULL
0.00
2938
SS Sheet Cutting and Binding Purpose
1
NULL
0.00
2939
2" SS Clamp
24
NULL
0.00
2940
1/2"X1/4" Brush Bush
4
NULL
0.00
2941
2"X8" SS Pipe Nipple
10
NULL
0.00
2942
2.5"X2" SS Reducer -(SCH-304)
4
NULL
0.00
2943
2.5" SS Tee
12
NULL
0.00
2944
2" SS Bend
24
NULL
0.00
2945
2" SS Union (SCH-304)
12
NULL
0.00
2946
4"X10 KG Pressure Gauge (Oil Type)
4
NULL
0.00
2947
2"X0.5" SS Reducer
5
NULL
0.00
2948
0.5" SS Bend
1
NULL
0.00
2949
0.5" SS NRV (T.T)
1
NULL
0.00
2950
0.5" SS Ball Valve (Flow Touch) T.T
2
NULL
0.00
2951
0.5" SS Socket
9
NULL
0.00
2952
0.5" SS Union-SCH-304
2
NULL
0.00
2953
0.5" SS Nipple
2
NULL
0.00
1706
2" SS Cross Tee
1
NULL
0.00
1925
3/4" SS Pipe
300
NULL
0.00
2954
Allen key Set
1
NULL
0.00
2955
10" Pliers
1
NULL
0.00
1830
21"X62" FRP Vessel With Top & Bottom Filter
2
NULL
0.00
1829
24"X72" FRP Vessel With Top & Bottom Filter
1
NULL
0.00
1831
30"X72" FRP Vessel With Top & Bottom Filter
1
NULL
0.00
1832
4" Carbon Vessel Auto Head
2
NULL
0.00
1833
4" Resin Vessel Auto Head
2
NULL
0.00
1788
Sand & Gravels
600
NULL
0.00
2969
RO Plant-1500 GPD
1
NULL
0.00
2970
42X72-48X72 Top staner ( Side Mountain)
1
NULL
0.00
2971
42X72/48X72 Bottom Staner ( side Mountain)
1
NULL
0.00
1531
Lime Powder
4800
0.00
0.00
2755
FRP Vessel (2472)
1
NULL
0.00
1766
Manganese Zeolite
120
NULL
0.00
1513
Ferrous Sulphete
15000
0.00
0.00
4041
Calibration Of Colorimeter
1
NULL
0.00
4038
Display-Model: JLT4, Velp Scientifica
2
NULL
0.00
4039
Main Board Chipset
2
NULL
0.00
4040
Main Board Repair
1
NULL
0.00
3512
RO Antiscalant
620
NULL
0.00
5103
200A MCC Panel (switchgear part)
1
NULL
0.00
5104
Automation Part
1
NULL
0.00
5127
Variable Frequency Drive 37 kw model-ATV630D37N4
1
NULL
0.00
1606
RO Membrane, BW 30 XFR RPO-400/34 Origin-USA
14
NULL
0.00
1610
RO Membrane, BW 30 PRO-365, Origin-KSA
41
NULL
0.00
1237
Ro Membrane, BW 30 PRO-400, Origin-KSA
161
0.00
0.00
1607
RO Membrane, SW 30 - 4040, Origin-USA
86
NULL
0.00
1612
Ultrafiltration SFP 2880 XP Integra, Origin-China
11
NULL
0.00
5216
Cartridge Filter 5micron L-30", (Model: CLR-5-30) ...
36
NULL
0.00
185
Activated Carbon
24378
0.00
0.00
1653
Manganese Dioxide
34300
NULL
0.00
3511
RO Antiscalant
2525
NULL
0.00
4646
Repair & Maintenance (Softener Unit Maintenance)
1
NULL
0.00
