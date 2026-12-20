<?php

namespace App\Services\Settings;

use App\Repositories\Settings\DabitVoucherRepositories;

class DabitVoucherService
{


    /**
     * @var DabitVoucherRepositories
     */
    private $systemRepositories;
    /**
     * AdminCourseService constructor.
     * @param DabitVoucherRepositories $DabitVoucherRepositories
     */

    public function __construct(DabitVoucherRepositories $systemRepositories)
    {
        $this->systemRepositories = $systemRepositories;
    }

    /**
     * @param $request
     * @return mixed
     */
    public function getAllOpening()
    {
        return $this->systemRepositories->getAllOpening();
    }

    /**
     * @param $request
     * @return mixed
     */
    public function getList($request)
    {
        // dd($request->all());
        return $this->systemRepositories->getList($request);
    }




    /**
     * @param $request
     * @return mixed
     */
    public function statusUpdate($request, $id)
    {
        return $this->systemRepositories->statusUpdate($request, $id);
    }

    public function statusValidation($request)
    {
        return [
            'id'                   => 'required',
            'status'               => 'required',
        ];
    }
    /**
     * @param $request
     * @return array
     */
    // public function storeValidation($request)
    // {
    //     dd($request->all());
    //     return [
    //         "invoice_no"            => "required",
    //         'project_id'            => 'nullable',
    //         'supplier_id'           => 'nullable',
    //         'customer_id'           => 'nullable',
    //         'employee_id'           => 'nullable',
    //         'date'                  => 'required',
    //         'note'                  => 'nullable'
    //     ];
    // }

    public function storeValidation($request)
{
    return [
        "invoice_no"            => "required",
        'date'                  => 'required|date',
        'note'                  => 'nullable',
        'supplier_id'           => 'nullable',
        'customer_id'           => 'nullable',
        'employee_id'           => 'nullable',
        'account_id'            => 'required|array|min:1',
        'account_id.*'          => 'required|exists:chart_of_accounts,id',
        'debit'                 => 'nullable|array',
        'debit.*'               => 'nullable|numeric|min:0',
        'credit'                => 'nullable|array',
        'credit.*'              => 'nullable|numeric|min:0',
        'payment_invoice'       => 'nullable|array',
        'payment_invoice.*'     => 'nullable|string',
        'cost_center_type'      => 'nullable|array',
        'cost_center_type.*'    => 'nullable|in:branch,project',
        'branch_id'             => 'nullable|array',
        'branch_id.*'           => 'nullable',
        'project_id'            => 'nullable|array',
        'project_id.*'          => 'nullable',
    ];
}


    /**
     * @param $id
     * @return array
     */
    public function updateValidation($request, $id)
    {
        // dd($request->all());
        return [
            'project_id'            => 'nullable',
            'supplier_id'           => 'nullable',
            'customer_id'           => 'nullable',
            'employee_id'           => 'nullable',
            'date'                  => 'required',
            'note'                  => 'nullable'
        ];
    }

 



    /**
     * @param $request
     * @return \App\Models\Opening
     */
    public function store($request)
    {
        return $this->systemRepositories->store($request);
    }

    /**
     * @param $request
     * @return \App\Models\Opening
     */
    public function details($id)
    {
        return $this->systemRepositories->details($id);
    }


    /**
     * @param $request
     * @param $id
     */
    public function update($request, $id)
    {
        return $this->systemRepositories->update($request, $id);
    }




    /**
     * @param $request
     * @param $id
     */
    public function destroy($id)
    {
        return $this->systemRepositories->destroy($id);
    }

    /**
     * @param $request
     * @param $id
     */
    public function approve($id)
    {
        return $this->systemRepositories->approve($id);
    }
}
