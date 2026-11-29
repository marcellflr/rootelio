<?php
declare(strict_types=1);

final class Customers
{
    /** Findet die Kundenakte zur Mail-Adresse des Tickets oder legt sie an. Verknüpft alle Tickets mit derselben Adresse. */
    public static function fromTicket(array $t): int
    {
        if ($t['customer_id']) return (int)$t['customer_id'];
        $email = mb_strtolower(trim((string)$t['email']));
        $id = $email !== '' ? (int)Db::value('SELECT id FROM customers WHERE email = ? LIMIT 1', [$email]) : 0;
        if (!$id) {
            $id = Db::insert('customers', [
                'ref' => self::nextRef(), 'name' => $t['name'], 'company' => $t['company'], 'email' => $email,
                'phone' => $t['phone'], 'address' => '', 'notes' => '', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if ($email !== '') Db::run('UPDATE tickets SET customer_id = ? WHERE email = ? AND customer_id IS NULL', [$id, $email]);
        Db::run('UPDATE tickets SET customer_id = ? WHERE id = ?', [$id, $t['id']]);
        return $id;
    }

    public static function nextRef(): string
    {
        $last = (string)Db::value("SELECT ref FROM customers ORDER BY id DESC LIMIT 1");
        $n = $last !== '' ? (int)substr($last, 2) + 1 : 1;
        return sprintf('K-%04d', $n);
    }

    public static function label(array $c): string
    {
        return trim((string)($c['company'] ?: $c['name'])) ?: (string)$c['email'];
    }
}
