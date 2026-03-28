-- database/sample_data.sql (v6) — prefill based on v5 examples
INSERT INTO cadets (name,email,phone,rank,head,cbw,chest,waist,inseam,shoe_size,notes) VALUES
('Adam Bowen','adam@example.com','0400 000 001','CDT','56','85','90','80','75','9','Example cadet'),
('Sophie Carter','sophie@example.com','0400 000 002','CDT','55','82','86','74','72','7','Size S'),
('Aria Khan','aria@example.com','0400 000 003','CDT','54','80','84','72','70','6','Notes here');

INSERT INTO items (name,size,stock_qty,barcode_value) VALUES
('SD Long Sleeve','S',10,'ITM-ABC123'),
('SD Long Sleeve','M',12,'ITM-DEF456'),
('GPU Coat','M',5,'ITM-GHI789'),
('Pugaree','Std',25,'ITM-JKL234');

-- Link some issues
INSERT INTO issues (cadet_id,item_id,qty,issued_at) VALUES
(1,1,1,NOW()),
(2,2,1,NOW()),
(3,4,1,NOW());
