-- Canadian iShares MERs verified on 2026-12-03 against the official MER column.
-- https://www.blackrock.com/ca/investors/en/products/product-list
-- The legacy import stored the listed percentages as fractions without dividing by 100.
-- Match that known bad value so the correction is safe to run more than once.
UPDATE funds AS fund
JOIN (
    SELECT 'XIC' AS fund_code, 0.0006 AS mer
    UNION ALL SELECT 'XEF', 0.0022
    UNION ALL SELECT 'XEQT', 0.0019
    UNION ALL SELECT 'XIU', 0.0017
    UNION ALL SELECT 'XUS', 0.0009
    UNION ALL SELECT 'XBB', 0.0010
    UNION ALL SELECT 'XTOT', 0.0008
    UNION ALL SELECT 'XDIV', 0.0011
    UNION ALL SELECT 'XSEM', 0.0033
    UNION ALL SELECT 'XQQ', 0.0039
    UNION ALL SELECT 'XGRO', 0.0019
    UNION ALL SELECT 'XEC', 0.0028
    UNION ALL SELECT 'XUU', 0.0007
    UNION ALL SELECT 'XAW', 0.0022
    UNION ALL SELECT 'XSB', 0.0010
    UNION ALL SELECT 'XEI', 0.0022
    UNION ALL SELECT 'XGD', 0.0061
    UNION ALL SELECT 'XCB', 0.0017
    UNION ALL SELECT 'XBAL', 0.0018
) AS verified ON verified.fund_code = fund.fund_code
SET fund.mer = verified.mer, fund.mer_as_of = '2026-12-03'
WHERE fund.provider = 'BlackRock' AND fund.mer = verified.mer * 100;
