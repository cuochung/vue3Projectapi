<?php
namespace App\Controllers;
use App\Models\GeneralModel;
date_default_timezone_set("Asia/Shanghai"); //設制現在時間,不然會抓伺服器設定的時間
header("Access-Control-Allow-Origin: *");
// header("Content-type:application/json; charset=utf-8");
// header("Access-Control-Allow-Headers: Content-type");

class General extends BaseController
{
    function index($databaseName,$sheetName)
    {
        echo 'use general:'.$databaseName;
        $model = new GeneralModel();
        $data = $model->getAll($databaseName,$sheetName);
        echo '<pre>';
        print_r($data);
        echo '</pre>';
    }

    function getAll($databaseName,$sheetName){
        $model = new \App\Models\GeneralModel(); //載入指定Model
        $query = $model->getAll($databaseName,$sheetName); //需傳入指定資料庫 $db ,再透過 $sheetName 取得指定表單內容
        $data = $query -> getResultArray(); //用getResult()的話,在php裡無法直接取用
        return $this->response->setJSON($data);
    }

    function add($databaseName,$sheetName){
        $model = new \App\Models\GeneralModel(); //載入指定Model
        $data = $this->request->getPost();

        $rs['state'] = $model->add($databaseName,$sheetName,$data);
        return $this->response->setJSON($rs);
    }

    function edit($databaseName,$sheetName){
        $model = new \App\Models\GeneralModel(); //載入指定Model
        $data = $this->request->getPost();

        $rs['state'] = $model->edit($databaseName,$sheetName,$data);
        return $this->response->setJSON($rs);
    }

    function delv3($databaseName,$sheetName){
        $model = new \App\Models\GeneralModel(); //載入指定Model
        $data = $this->request->getPost();

        $snkey = $data['snkey'];
		unset($data['snkey']);

		//記錄刪除的人,時間,內容
		$outdata['del_state'] = $model->add($databaseName,'deldata',$data);

        $outdata['state'] = $model->del($databaseName,$sheetName,$snkey);
        return $this->response->setJSON($outdata);
    }

    //多筆型處理
    function addMulti($databaseName,$sheetName)  //多筆型新增
	{
        // set_time_limit(600);  //設定系統反應時間加長到600秒
		$model = new GeneralModel(); //載入指定Model
		$data = $this->request->getPost();

		foreach ($data as $key => $value) {
			$outdata[$key] = $model->add($databaseName,$sheetName, $value);
		}
		return $this->response->setJSON($outdata);
	}

    function editMulti($databaseName,$sheetName)  //多筆型更新
	{
		$model = new GeneralModel(); //載入指定Model
        $data = $this->request->getPost();

        foreach ($data as $key => $value) {
            $outdata[$key] = $model->edit($databaseName,$sheetName,$value);
		}
        return $this->response->setJSON($outdata);

	}

    //上傳處理
    //上傳圖片
    function upload($databaseName,$sheetName) 
    {  
        $model = new \App\Models\GeneralModel(); //載入指定Model
        $data = $this->request->getPost();

        $fileInfo = $this->request->getFile('file'); //取得上傳檔案
        // $newName = $p_num.'.jpg'; //設定新檔名
        $newName = $fileInfo->getRandomName(); //設定新檔名
        $uploadPath = FCPATH .'upload';  //設定上傳暫存檔案位置
        
        //調整檔案size -> save到指定目錄中
        $image = \Config\Services::image()
            ->withFile($fileInfo)
            ->resize(480, 480, true, 'height');
            
        if ($image->save($uploadPath .'/'.$sheetName.'/'. $newName)){
            $uploadRs = array(
                'state' => 1,
                'picName' => $newName,
            );
        }else{
            $uploadRs = array('state' => 0);
        }
        return $this->response->setJSON($uploadRs); //回傳建構檔案名稱
	}
    
    //多筆上傳 $database是資料庫中的table名 = 存檔的目錄名
	function fileUploadMulti($databaseName,$database) 
	{   
		$model = new GeneralModel(); //載入指定Model
        $uploadPath = FCPATH .'upload';  //設定上傳暫存檔案位置
        $data = $this->request->getPost(); //取得資料用
        $files = $this->request->getFiles(); //取得上傳的檔案

		$picArr = [];	
        foreach($files['files'] as $fileInfo) {
            //取得副檔名及建構檔名
            $newName = $fileInfo->getRandomName(); //設定新檔名

            //上傳及縮圖
            $image = \Config\Services::image()
            ->withFile($fileInfo)
            ->resize(480, 480, true, 'height');
            
            if ($image->save($uploadPath .'/'.$database.'/'. $newName)){
                //將新檔名放入 picArr 陣列
                // array_push($picArr,$newName);
                array_push($picArr,[
                    'state'=> 1,
                    'picName' => $newName,
                    'picOriginalName' => $fileInfo-> getName()
                ]);
            }else{
                array_push($picArr,[
                    'state'=> 0,
                    'picOriginalName' => $fileInfo-> getName()
                ]);
            }
            
        }
		return $this->response->setJSON($picArr); //回傳建構檔案名稱
	}

    //2023.11.11 加入判斷'lazypic.jpg'時中斷執行
	function delPic($directory,$file)   //刪除資料庫中的實際圖片
	{
		if ($file == 'lazypic.jpg'){exit;}
		
		$path = FCPATH.'upload/'.$directory.'/'.$file;
        if (is_file($path)){
			unlink($path); 
            echo 'del pic ok';
		}else{
            echo 'no pic';
        }
		
	}

}
